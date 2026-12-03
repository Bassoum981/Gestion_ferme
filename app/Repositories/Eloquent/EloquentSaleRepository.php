<?php

namespace App\Repositories\Eloquent;

use App\Enums\SaleStatus;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EloquentSaleRepository implements SaleRepositoryInterface
{
    public function list(?SaleStatus $status = null, bool $unpaidOnly = false, ?int $customerId = null, ?string $search = null, int $limit = 200): Collection
    {
        $search = $search === null ? '' : trim($search);

        return Sale::query()
            ->with(['customer', 'creator'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($unpaidOnly, fn (Builder $query) => $query->where('status', SaleStatus::Confirmed)->whereColumn('paid_amount', '<', 'total_amount'))
            ->when($customerId, fn (Builder $query) => $query->where('customer_id', $customerId))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->withTrashed()->where('name', 'like', $like)));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function totalReceivable(): int
    {
        return (int) Sale::query()
            ->where('status', SaleStatus::Confirmed)
            ->sum(DB::raw('total_amount - paid_amount'));
    }

    public function findOrFail(int $id): Sale
    {
        return Sale::query()->with(['customer', 'items.sellable', 'payments.creator', 'creator', 'canceller'])->findOrFail($id);
    }

    public function lockForUpdate(int $id): Sale
    {
        return Sale::query()->with('items')->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Sale
    {
        $sale = new Sale;
        $sale->forceFill($attributes)->save();

        return $sale;
    }

    public function apply(Sale $sale, array $attributes): void
    {
        $sale->forceFill($attributes)->save();
    }

    public function delete(Sale $sale): void
    {
        $sale->delete();
    }

    public function nextSequence(int $year): int
    {
        // Archivés compris ; CAST pour l'ordre numérique ; verrou contre deux confirmations simultanées.
        $max = DB::table('sales')
            ->where('number', 'like', "VTE-{$year}-%")
            ->lockForUpdate()
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(number, '-', -1) AS UNSIGNED)) as max_sequence")
            ->value('max_sequence');

        return ((int) $max) + 1;
    }

    public function addItem(Sale $sale, Model $sellable, array $attributes): SaleItem
    {
        $item = new SaleItem;
        $item->forceFill($attributes + ['sale_id' => $sale->id]);
        $item->sellable()->associate($sellable);
        $item->save();

        return $item;
    }

    public function updateItem(SaleItem $item, array $attributes): void
    {
        $item->forceFill($attributes)->save();
    }

    public function deleteItem(SaleItem $item): void
    {
        $item->delete();
    }

    public function findItemOrFail(int $id): SaleItem
    {
        return SaleItem::query()->findOrFail($id);
    }

    public function addPayment(Sale $sale, array $attributes): Payment
    {
        return $sale->payments()->create($attributes);
    }

    public function findPaymentOrFail(int $id): Payment
    {
        return Payment::query()->findOrFail($id);
    }

    public function deletePayment(Payment $payment): void
    {
        $payment->delete();
    }

    public function paidAmount(Sale $sale): int
    {
        return (int) Payment::query()->where('sale_id', $sale->id)->sum('amount');
    }

    public function hasItemsFor(Model $sellable): bool
    {
        return SaleItem::query()
            ->where('sellable_type', $sellable->getMorphClass())
            ->where('sellable_id', $sellable->getKey())
            ->exists();
    }
}
