<?php

namespace App\Services;

use App\Enums\CostTargetType;
use App\Exceptions\Domain\ExpenseRuleException;
use App\Exceptions\Domain\InventoryRuleException;
use App\Models\Expense;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Dépenses (admin) : salaires, énergie, transport, soins… La paie n'est pas suivie à part :
 * un salaire est une dépense « main-d'œuvre » (décision du 2026-12-07).
 *
 * Les justificatifs sont des chemins sur le disque privé « local » : le stockage du fichier
 * reste au composant (requête HTTP), le service ne manipule que des chemins.
 */
class ExpenseService
{
    /** Disque privé (storage/app/private), jamais servi publiquement. */
    public const DISK = 'local';

    public function __construct(
        private readonly ExpenseRepositoryInterface $expenses,
        private readonly ExpenseCategoryRepositoryInterface $categories,
        private readonly SupplierRepositoryInterface $suppliers,
        private readonly CostTargetResolver $targets,
    ) {}

    /**
     * @param  array{expense_category_id: int, supplier_id: ?int, date: CarbonImmutable, amount: int, description: string, target_type: ?CostTargetType, target_id: ?int, attachment_path: ?string}  $data
     *
     * @throws ExpenseRuleException|InventoryRuleException
     */
    public function create(array $data): Expense
    {
        $this->assertAmountAndDate($data['amount'], $data['date']);

        return DB::transaction(function () use ($data): Expense {
            $this->categories->findOrFail($data['expense_category_id']);
            if ($data['supplier_id'] !== null) {
                $this->suppliers->findOrFail($data['supplier_id']);
            }

            return $this->expenses->create(
                $this->attributes($data) + ['attachment_path' => $data['attachment_path']],
                $this->targets->resolve($data['target_type'], $data['target_id'], mustBeActive: false),
            );
        });
    }

    /**
     * Modification (justificatif à part : replaceAttachment). Une catégorie ou un fournisseur
     * archivés restent acceptés s'ils étaient déjà ceux de la dépense.
     *
     * @param  array{expense_category_id: int, supplier_id: ?int, date: CarbonImmutable, amount: int, description: string, target_type: ?CostTargetType, target_id: ?int}  $data
     *
     * @throws ExpenseRuleException|InventoryRuleException
     */
    public function update(Expense $expense, array $data): Expense
    {
        $this->assertNotPurchase($expense);
        $this->assertAmountAndDate($data['amount'], $data['date']);

        return DB::transaction(function () use ($expense, $data): Expense {
            if ($data['expense_category_id'] !== $expense->expense_category_id) {
                $this->categories->findOrFail($data['expense_category_id']);
            }
            if ($data['supplier_id'] !== null && $data['supplier_id'] !== $expense->supplier_id) {
                $this->suppliers->findOrFail($data['supplier_id']);
            }

            return $this->expenses->update(
                $expense,
                $this->attributes($data),
                $this->targets->resolve($data['target_type'], $data['target_id'], mustBeActive: false),
            );
        });
    }

    /**
     * Suppression douce, journalisée ; le justificatif est conservé (preuve en cas de litige).
     *
     * @throws ExpenseRuleException
     */
    public function delete(Expense $expense): void
    {
        $this->assertNotPurchase($expense);

        $this->expenses->delete($expense);
    }

    /**
     * Remplace (ou ajoute) le justificatif, y compris d'une dépense d'achat (reçu apporté après coup).
     * L'ancien fichier est supprimé du disque une fois la base à jour.
     */
    public function replaceAttachment(Expense $expense, string $path): void
    {
        $previous = $expense->attachment_path;

        $this->expenses->update($expense, ['attachment_path' => $path], $expense->target);

        if ($previous !== null && $previous !== $path) {
            Storage::disk(self::DISK)->delete($previous);
        }
    }

    /**
     * @param  array{expense_category_id: int, supplier_id: ?int, date: CarbonImmutable, amount: int, description: string}  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'expense_category_id' => $data['expense_category_id'],
            'supplier_id' => $data['supplier_id'],
            'date' => $data['date'],
            'amount' => $data['amount'],
            'description' => trim($data['description']),
        ];
    }

    /**
     * @throws ExpenseRuleException
     */
    private function assertNotPurchase(Expense $expense): void
    {
        if ($expense->isPurchase()) {
            throw ExpenseRuleException::linkedToPurchase();
        }
    }

    /**
     * @throws ExpenseRuleException
     */
    private function assertAmountAndDate(int $amount, CarbonImmutable $date): void
    {
        if ($amount <= 0) {
            throw ExpenseRuleException::zeroAmount();
        }

        if ($date->isAfter(CarbonImmutable::today())) {
            throw ExpenseRuleException::dateInFuture();
        }
    }
}
