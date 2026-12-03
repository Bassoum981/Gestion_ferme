<?php

namespace App\Services;

use App\Enums\ExportType;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\EggCollection;
use App\Models\Expense;
use App\Models\InventoryMovement;
use App\Models\PoultryBatch;
use App\Models\Revenue;
use App\Repositories\Contracts\ExportRepositoryInterface;
use App\Support\Quantity;
use Carbon\CarbonImmutable;

/**
 * Exports CSV pour Excel en français : séparateur « ; », UTF-8 avec BOM (accents), dates
 * JJ/MM/AAAA, montants entiers en FCFA, décimales à la virgule.
 *
 * Sécurité (injection de formules) : une cellule texte commençant par = + - @ ou une
 * tabulation serait exécutée comme formule par Excel ; elle est préfixée d'une apostrophe.
 * Les nombres sont écrits tels quels (un montant négatif reste un nombre).
 */
class CsvExportService
{
    private const SEPARATOR = ';';

    public function __construct(private readonly ExportRepositoryInterface $exports) {}

    /**
     * Écrit l'export complet (en-tête puis lignes) dans le flux donné.
     *
     * @param  resource  $stream
     */
    public function write($stream, ExportType $type, CarbonImmutable $from, CarbonImmutable $to): void
    {
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $type->headers(), self::SEPARATOR, '"', '');

        foreach ($this->rows($type, $from, $to) as $row) {
            fputcsv($stream, array_map($this->cell(...), $row), self::SEPARATOR, '"', '');
        }
    }

    public function filename(ExportType $type, CarbonImmutable $from, CarbonImmutable $to): string
    {
        return $type->isSnapshot()
            ? sprintf('%s_%s.csv', $type->value, CarbonImmutable::today()->toDateString())
            : sprintf('%s_%s_%s.csv', $type->value, $from->toDateString(), $to->toDateString());
    }

    /**
     * @return iterable<list<string|int|null>>
     */
    private function rows(ExportType $type, CarbonImmutable $from, CarbonImmutable $to): iterable
    {
        return match ($type) {
            ExportType::Revenues => $this->exports->revenues($from, $to)->map(fn (Revenue $revenue): array => [
                $revenue->number,
                $this->date($revenue->date),
                $revenue->customer?->name,
                $revenue->kind->label(),
                $revenue->label,
                $revenue->quantity,
                $revenue->amount,
                $revenue->paid_amount,
                $revenue->remainingAmount(),
                CostTargetResolver::label($revenue->target),
                $revenue->isCancelled() ? 'Oui' : 'Non',
                $revenue->cancel_reason,
            ]),
            ExportType::Expenses => $this->exports->expenses($from, $to)->map(fn (Expense $expense): array => [
                $this->date($expense->date),
                $expense->category->name,
                $expense->supplier?->name,
                $expense->description,
                $expense->amount,
                CostTargetResolver::label($expense->target),
                $expense->purchase !== null ? 'Oui' : 'Non',
            ]),
            ExportType::InventoryMovements => $this->exports->inventoryMovements($from, $to)->map(fn (InventoryMovement $movement): array => [
                $this->date($movement->date),
                $movement->item->name,
                $movement->item->unit,
                $movement->type->label(),
                $this->decimal(Quantity::toMilli($movement->quantity)),
                $movement->value,
                CostTargetResolver::label($movement->target),
                $movement->reason,
            ]),
            ExportType::EggCollections => $this->exports->eggCollections($from, $to)->map(fn (EggCollection $collection): array => [
                $this->date($collection->date),
                $collection->batch->code,
                $collection->batch->species->name,
                $collection->collected,
                $collection->broken,
                $collection->goodEggs(),
            ]),
            ExportType::Batches => $this->exports->batches($from, $to)->map(fn (PoultryBatch $batch): array => [
                $batch->code,
                $batch->species->name,
                $batch->building->name,
                $batch->purpose->label(),
                $batch->status->label(),
                $this->date($batch->start_date),
                $batch->initial_count,
                (int) $batch->getAttribute('period_mortality'),
                (int) $batch->getAttribute('period_outputs'),
                $batch->initial_count - (int) $batch->getAttribute('mortality_until_end') - (int) $batch->getAttribute('outputs_until_end'),
                (int) $batch->getAttribute('period_collected'),
            ]),
            ExportType::Animals => $this->animalRows(),
            ExportType::AnimalEvents => $this->exports->animalEvents($from, $to)->map(fn (AnimalEvent $event): array => [
                $this->date($event->date),
                $event->animal->tag_number,
                $event->animal->species->name,
                $event->type->label(),
                $event->value === null ? null : str_replace('.', ',', (string) $event->value),
                $event->details,
            ]),
        };
    }

    /**
     * @return iterable<list<string|int|null>>
     */
    private function animalRows(): iterable
    {
        $weighings = $this->exports->lastWeighings();

        return $this->exports->animals()->map(fn (Animal $animal): array => [
            $animal->tag_number,
            $animal->name,
            $animal->species->name,
            $animal->herd->name,
            $animal->sex->label(),
            $animal->breed,
            $this->date($animal->birth_date),
            $animal->origin->label(),
            $this->date($animal->purchase_date),
            $animal->purchase_price,
            $animal->status->label(),
            $this->date($animal->exit_date),
            isset($weighings[$animal->id]) ? str_replace('.', ',', $weighings[$animal->id]['value']) : null,
            isset($weighings[$animal->id]) ? $this->date(CarbonImmutable::parse($weighings[$animal->id]['date'])) : null,
        ]);
    }

    private function cell(string|int|null $value): string|int
    {
        if ($value === null) {
            return '';
        }

        // Un nombre décimal produit par l'export (« -12,500 ») reste un nombre : le neutraliser
        // le transformerait en texte qu'Excel ne sait plus sommer. Seul le texte libre est protégé.
        if (is_string($value) && preg_match('/^-?\d+(,\d+)?$/', $value) === 1) {
            return $value;
        }

        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function date(?CarbonImmutable $date): ?string
    {
        return $date?->format('d/m/Y');
    }

    /**
     * Millièmes → décimal à la virgule, sans séparateur de milliers (lisible par Excel).
     */
    private function decimal(int $milli): string
    {
        return str_replace('.', ',', Quantity::toDecimal($milli));
    }
}
