<?php

namespace App\Livewire\Inventory;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Concerns\WithCostTargets;
use App\Livewire\Forms\Inventory\InventoryEntryForm;
use App\Livewire\Forms\Inventory\InventoryItemForm;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Repositories\Contracts\InventoryMovementRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Services\ExpenseService;
use App\Services\InventoryItemService;
use App\Services\InventoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Intrants : stock (quantités, alertes de seuil), consommation imputée et perte (inventory.consume) ;
 * achat avec justificatif, ajustement, annulation d'achat et catalogue (admin).
 *
 * Données financières (valeurs, coût moyen, montants) chargées seulement si l'utilisateur
 * peut les voir (policy viewValues) : rien n'atteint la réponse d'un compte sans finance.view (section 8).
 *
 * @property-read bool $canSeeValues
 * @property-read Collection<int, InventoryItem> $items
 * @property-read array<int, array{quantity: int, value: int}> $stock
 * @property-read Collection<int, InventoryMovement> $movements
 */
#[Layout('layouts.app')]
#[Title('Intrants')]
class InventoryIndex extends Component
{
    use WithCostTargets, WithFileUploads;

    /** Filtre de l'historique ; 0 = tous les intrants. */
    #[Url(as: 'intrant')]
    public int $itemFilter = 0;

    public InventoryEntryForm $entry;

    public bool $showEntry = false;

    #[Locked]
    public string $entryKind = 'consumption';

    /** Justificatif d'achat (PDF ou image, 5 Mo). */
    public ?TemporaryUploadedFile $attachment = null;

    public InventoryItemForm $itemForm;

    public bool $showItem = false;

    #[Locked]
    public ?int $editingItemId = null;

    public bool $showCancel = false;

    #[Locked]
    public ?int $cancellingId = null;

    public string $cancelReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', InventoryItem::class);
    }

    #[Computed]
    public function canSeeValues(): bool
    {
        return (bool) auth()->user()?->can('viewValues', InventoryMovement::class);
    }

    /**
     * Avec inventory.manage : tous les intrants non archivés. Sinon : actifs, ou désactivés avec du stock.
     *
     * @return Collection<int, InventoryItem>
     */
    #[Computed]
    public function items(): Collection
    {
        $stock = $this->stock;

        return app(InventoryItemRepositoryInterface::class)->all()
            ->filter(fn (InventoryItem $item): bool => $this->canSeeValues || $item->is_active || ($stock[$item->id]['quantity'] ?? 0) !== 0)
            ->values();
    }

    /**
     * @return array<int, array{quantity: int, value: int}>
     */
    #[Computed]
    public function stock(): array
    {
        $stock = app(InventoryMovementRepositoryInterface::class)->stockByItem();

        // Sans finance.view : quantités seulement.
        return $this->canSeeValues ? $stock : array_map(fn (array $row): array => ['quantity' => $row['quantity'], 'value' => 0], $stock);
    }

    /**
     * @return Collection<int, InventoryMovement>
     */
    #[Computed]
    public function movements(): Collection
    {
        return app(InventoryMovementRepositoryInterface::class)->recent($this->itemFilter ?: null, 100, $this->canSeeValues);
    }

    public function newEntry(string $kind): void
    {
        $this->authorizeKind($kind);

        $this->entry->reset();
        $this->resetValidation();
        $this->attachment = null;
        $this->entryKind = $kind;
        $this->entry->date = today()->toDateString();
        $this->entry->item_id = $this->itemFilter ?: $this->items->firstWhere('is_active', true)?->id;
        $this->showEntry = true;
    }

    public function saveEntry(InventoryService $service): void
    {
        $this->authorizeKind($this->entryKind);

        $this->entry->forKind($this->entryKind)->validate();
        if ($this->entryKind === 'purchase') {
            $this->validate(['attachment' => self::attachmentRules()], attributes: ['attachment' => 'justificatif']);
        }

        $path = $this->entryKind === 'purchase' ? $this->attachment?->store('expenses', ExpenseService::DISK) : null;
        $path = $path === false ? null : $path;

        try {
            $itemId = (int) $this->entry->item_id;
            $quantity = $this->entry->quantityMilli();
            $date = $this->entry->parsedDate();

            match ($this->entryKind) {
                'consumption' => $service->consume($itemId, $date, $quantity, $this->entry->targetType(), $this->entry->targetId(), $this->entry->cleanNotes()),
                'loss' => $service->recordLoss($itemId, $date, $quantity, $this->entry->cleanNotes()),
                'adjustment' => $service->adjust($itemId, $date, $this->entry->direction === 'in' ? $quantity : -$quantity, $this->entry->notes),
                default => $service->purchase($itemId, [
                    'date' => $date,
                    'quantity' => $quantity,
                    'amount' => (int) $this->entry->amount,
                    'supplier_id' => $this->entry->supplier_id === null || $this->entry->supplier_id === '' ? null : (int) $this->entry->supplier_id,
                    'notes' => $this->entry->cleanNotes(),
                    'attachment_path' => $path,
                ]),
            };
        } catch (BusinessRuleException $exception) {
            if ($path !== null) {
                Storage::disk(ExpenseService::DISK)->delete($path);
            }
            $this->addError('entry.quantity', $exception->getMessage());

            return;
        }

        $this->showEntry = false;
        $this->attachment = null;
        unset($this->stock, $this->items, $this->movements);
        $this->dispatch('notify', message: match ($this->entryKind) {
            'consumption' => 'Consommation enregistrée.',
            'loss' => 'Perte enregistrée.',
            'adjustment' => 'Ajustement enregistré.',
            default => 'Achat enregistré (stock et dépense).',
        });
    }

    public function createItem(): void
    {
        $this->authorize('create', InventoryItem::class);

        $this->itemForm->reset();
        $this->resetValidation();
        $this->editingItemId = null;
        $this->showItem = true;
    }

    public function editItem(int $id): void
    {
        $item = app(InventoryItemRepositoryInterface::class)->findOrFail($id);
        $this->authorize('update', $item);

        $this->resetValidation();
        $this->itemForm->fillFrom($item);
        $this->editingItemId = $item->id;
        $this->showItem = true;
    }

    public function saveItem(InventoryItemService $service): void
    {
        $item = $this->editingItemId !== null ? app(InventoryItemRepositoryInterface::class)->findOrFail($this->editingItemId) : null;
        $this->authorize($item ? 'update' : 'create', $item ?? InventoryItem::class);

        $this->itemForm->ignoring($this->editingItemId)->validate();

        try {
            $item ? $service->update($item, $this->itemForm->toData()) : $service->create($this->itemForm->toData());
        } catch (BusinessRuleException $exception) {
            $this->addError('itemForm.unit', $exception->getMessage());

            return;
        }

        $this->showItem = false;
        unset($this->items);
        $this->dispatch('notify', message: $item ? 'Intrant modifié.' : 'Intrant ajouté.');
    }

    public function archiveItem(int $id, InventoryItemService $service): void
    {
        $item = app(InventoryItemRepositoryInterface::class)->findOrFail($id);
        $this->authorize('delete', $item);

        try {
            $service->archive($item);
            unset($this->items);
            $this->dispatch('notify', message: "Intrant « {$item->name} » archivé.");
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    public function openCancel(int $id): void
    {
        $movement = app(InventoryMovementRepositoryInterface::class)->findOrFail($id);
        $this->authorize('cancel', $movement);

        $this->resetValidation();
        $this->cancellingId = $movement->id;
        $this->cancelReason = '';
        $this->showCancel = true;
    }

    public function cancelPurchase(InventoryService $service): void
    {
        abort_if($this->cancellingId === null, 404);
        $movement = app(InventoryMovementRepositoryInterface::class)->findOrFail($this->cancellingId);
        $this->authorize('cancel', $movement);

        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], attributes: ['cancelReason' => 'motif']);

        try {
            $service->cancelPurchase($movement->id, $this->cancelReason);
        } catch (BusinessRuleException $exception) {
            $this->addError('cancelReason', $exception->getMessage());

            return;
        }

        $this->showCancel = false;
        unset($this->stock, $this->movements);
        $this->dispatch('notify', message: 'Achat annulé : stock et dépense retirés.');
    }

    /**
     * Justificatif : PDF ou image, 5 Mo maximum (MIME réel vérifié, pas seulement l'extension).
     *
     * @return list<string>
     */
    public static function attachmentRules(): array
    {
        return ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp'];
    }

    public function render(): View
    {
        return view('livewire.inventory.inventory-index', [
            'categories' => $this->showItem ? app(ExpenseCategoryRepositoryInterface::class)->all() : collect(),
            'suppliers' => $this->showEntry && $this->entryKind === 'purchase' ? app(SupplierRepositoryInterface::class)->all() : collect(),
            'selectedItem' => $this->items->firstWhere('id', (int) $this->entry->item_id),
        ]);
    }

    /**
     * Le type vient du client : quatre valeurs admises, chacune avec son autorisation.
     */
    private function authorizeKind(string $kind): void
    {
        abort_unless(in_array($kind, InventoryEntryForm::KINDS, true), 404);

        $this->authorize(match ($kind) {
            'consumption' => 'consume',
            'loss' => 'recordLoss',
            'purchase' => 'purchase',
            default => 'adjust',
        }, InventoryMovement::class);
    }
}
