<?php

namespace App\Services;

use App\Enums\EggMovementType;
use App\Enums\ProductionRunType;
use App\Enums\ProductMovementType;
use App\Enums\ProductType;
use App\Exceptions\Domain\BatchRuleException;
use App\Exceptions\Domain\EggRuleException;
use App\Exceptions\Domain\ProductStockException;
use App\Models\PoultryBatch;
use App\Models\Product;
use App\Models\ProductionRun;
use App\Repositories\Contracts\EggStockRepositoryInterface;
use App\Repositories\Contracts\PoultryBatchRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ProductStockRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Produits finis (CLAUDE.md, sections 4.6 et 5).
 *
 * - Conditionnement : N barquettes → −N × contenance œufs vrac de l'espèce (« conditionnement »)
 *   et +N unités du produit (« production »), dans une transaction.
 * - Abattage et mise en boîtes : boîtes entières seulement → sortie « abattage » de
 *   N × contenance oiseaux du lot et +N boîtes du produit viande.
 * - Perte (ouvrier), ajustement avec motif (admin) ; aucun stock négatif (règle 1).
 * - Annulation d'une opération (admin) : mouvements inverses, l'opération reste dans l'historique.
 *
 * Verrous, toujours dans le même ordre pour éviter les interblocages :
 * lot (mise en boîtes) → espèce (œufs vrac) → produit → opération.
 */
class ProductStockService
{
    public function __construct(
        private readonly ProductStockRepositoryInterface $stock,
        private readonly EggStockRepositoryInterface $eggStock,
        private readonly PoultryBatchRepositoryInterface $batches,
        private readonly PoultryBatchService $batchService,
        private readonly ProductRepositoryInterface $products,
    ) {}

    /**
     * @throws ProductStockException|EggRuleException
     */
    public function packageEggs(int $productId, CarbonImmutable $date, int $units): ProductionRun
    {
        $this->assertQuantityAndDate($units, $date);

        return DB::transaction(function () use ($productId, $date, $units): ProductionRun {
            // Espèce lue sans verrou (figée une fois le produit utilisé), verrouillée avant le produit.
            $this->eggStock->lockSpecies($this->products->findOrFail($productId)->species_id);
            $product = $this->stock->lockProduct($productId);
            $this->assertProduct($product, ProductType::Eggs);

            $eggs = $units * $product->packaging->unit_quantity;
            $available = $this->eggStock->stock($product->species_id);
            if ($eggs > $available) {
                throw EggRuleException::insufficientStock($product->species->name, $available, $eggs);
            }

            $run = $this->stock->createRun([
                'type' => ProductionRunType::EggPackaging,
                'product_id' => $product->id,
                'species_id' => $product->species_id,
                'date' => $date,
                'units' => $units,
                'unit_quantity' => $product->packaging->unit_quantity,
            ]);

            $this->eggStock->record([
                'species_id' => $product->species_id,
                'date' => $date,
                'type' => EggMovementType::Packaging,
                'quantity' => -$eggs,
                'reason' => null,
                'source_type' => $run->getMorphClass(),
                'source_id' => $run->id,
            ]);

            $this->recordForRun($run, $units, null);

            return $run;
        });
    }

    /**
     * Abattage d'oiseaux d'un lot et mise en boîtes (boîtes entières).
     *
     * @throws ProductStockException|BatchRuleException
     */
    public function boxMeat(PoultryBatch $batch, int $productId, CarbonImmutable $date, int $boxes): ProductionRun
    {
        $this->assertQuantityAndDate($boxes, $date);

        return DB::transaction(function () use ($batch, $productId, $date, $boxes): ProductionRun {
            // Verrou du lot d'abord (ordre commun) ; recordSlaughter le contrôle (actif, date, effectif).
            $batch = $this->batches->lockForUpdate($batch->id);
            $product = $this->stock->lockProduct($productId);
            $this->assertProduct($product, ProductType::Meat);

            if ($product->species_id !== $batch->species_id) {
                throw ProductStockException::speciesMismatch($product->label(), $batch->code);
            }

            $birds = $boxes * $product->packaging->unit_quantity;
            $output = $this->batchService->recordSlaughter(
                $batch,
                $date,
                $birds,
                "Mise en boîtes : {$boxes} × {$product->packaging->name}",
            );

            $run = $this->stock->createRun([
                'type' => ProductionRunType::SlaughterBoxing,
                'product_id' => $product->id,
                'species_id' => $product->species_id,
                'poultry_batch_id' => $batch->id,
                'batch_output_id' => $output->id,
                'date' => $date,
                'units' => $boxes,
                'unit_quantity' => $product->packaging->unit_quantity,
            ]);

            $this->recordForRun($run, $boxes, null);

            return $run;
        });
    }

    /**
     * Annulation d'une opération erronée : le produit est retiré du stock (s'il y est encore),
     * les œufs reviennent en vrac ou les oiseaux dans le lot (lot encore actif).
     *
     * @throws ProductStockException|BatchRuleException
     */
    public function cancelRun(ProductionRun $run, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ProductStockException::reasonRequired();
        }

        DB::transaction(function () use ($run, $reason): void {
            $run = $this->stock->lockRun($run->id);
            if ($run->isCancelled()) {
                throw ProductStockException::alreadyCancelled();
            }

            if ($run->type === ProductionRunType::SlaughterBoxing && $run->batch_output_id !== null) {
                $output = $this->batches->findOutputOrFail($run->batch_output_id);
                $this->batchService->removeSlaughter($output);
            } else {
                $this->eggStock->lockSpecies($run->species_id);
            }

            $product = $this->stock->lockProduct($run->product_id);
            $available = $this->stock->stock($product->id);
            if ($available < $run->units) {
                throw ProductStockException::cannotCancelSold($product->label(), $available, $run->units);
            }

            $note = 'Annulation : '.$reason;

            if ($run->type === ProductionRunType::EggPackaging) {
                $this->eggStock->record([
                    'species_id' => $run->species_id,
                    'date' => CarbonImmutable::today(),
                    'type' => EggMovementType::Packaging,
                    'quantity' => $run->rawQuantity(),
                    'reason' => $note,
                    'source_type' => $run->getMorphClass(),
                    'source_id' => $run->id,
                ]);
            }

            $this->recordForRun($run, -$run->units, $note, CarbonImmutable::today());

            $this->stock->applyToRun($run, [
                'cancelled_at' => CarbonImmutable::now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $reason,
            ]);
        });
    }

    /**
     * Perte (barquette cassée, viande avariée…).
     *
     * @throws ProductStockException
     */
    public function recordLoss(int $productId, CarbonImmutable $date, int $units, ?string $reason): void
    {
        $this->assertQuantityAndDate($units, $date);

        DB::transaction(function () use ($productId, $date, $units, $reason): void {
            $product = $this->stock->lockProduct($productId);
            $this->assertAvailable($product, $units);

            $this->stock->record([
                'product_id' => $product->id,
                'date' => $date,
                'type' => ProductMovementType::Loss,
                'quantity' => -$units,
                'reason' => $this->clean($reason),
            ]);
        });
    }

    /**
     * Ajustement d'inventaire (+ ou −), motif obligatoire (règle 5.4).
     *
     * @throws ProductStockException
     */
    public function adjust(int $productId, CarbonImmutable $date, int $quantity, string $reason): void
    {
        $reason = $this->clean($reason);
        if ($reason === null) {
            throw ProductStockException::reasonRequired();
        }

        $this->assertQuantityAndDate(abs($quantity), $date);

        DB::transaction(function () use ($productId, $date, $quantity, $reason): void {
            $product = $this->stock->lockProduct($productId);
            if ($quantity < 0) {
                $this->assertAvailable($product, -$quantity);
            }

            $this->stock->record([
                'product_id' => $product->id,
                'date' => $date,
                'type' => ProductMovementType::Adjustment,
                'quantity' => $quantity,
                'reason' => $reason,
            ]);
        });
    }

    public function stock(int $productId): int
    {
        return $this->stock->stock($productId);
    }

    /**
     * @return array<int, int>
     */
    public function stockByProduct(): array
    {
        return $this->stock->stockByProduct();
    }

    private function recordForRun(ProductionRun $run, int $quantity, ?string $reason, ?CarbonImmutable $date = null): void
    {
        $this->stock->record([
            'product_id' => $run->product_id,
            'date' => $date ?? $run->date,
            'type' => ProductMovementType::Production,
            'quantity' => $quantity,
            'reason' => $reason,
            'source_type' => $run->getMorphClass(),
            'source_id' => $run->id,
        ]);
    }

    /**
     * @throws ProductStockException
     */
    private function assertProduct(Product $product, ProductType $type): void
    {
        if ($product->type !== $type || ! $product->is_active || $product->trashed()) {
            throw ProductStockException::wrongProductType($product->label(), mb_strtolower($type->label()));
        }
    }

    /**
     * @throws ProductStockException
     */
    private function assertAvailable(Product $product, int $units): void
    {
        $available = $this->stock->stock($product->id);

        if ($units > $available) {
            throw ProductStockException::insufficientStock($product->label(), $available, $units);
        }
    }

    /**
     * @throws ProductStockException
     */
    private function assertQuantityAndDate(int $quantity, CarbonImmutable $date): void
    {
        if ($quantity <= 0) {
            throw ProductStockException::zeroQuantity();
        }

        if ($date->isAfter(CarbonImmutable::today())) {
            throw ProductStockException::dateInFuture();
        }
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
