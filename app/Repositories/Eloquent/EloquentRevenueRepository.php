<?php

namespace App\Repositories\Eloquent;

use App\Models\Animal;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Revenue;
use App\Models\RevenuePayment;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EloquentRevenueRepository implements RevenueRepositoryInterface
{
    public function list(CarbonImmutable $month, string $filter = 'all', ?int $customerId = null, ?string $search = null): Collection
    {
        $search = $search === null ? '' : trim($search);

        return Revenue::query()
            ->with(['customer', 'creator'])
            // Les créances se suivent tous mois confondus ; le reste, mois par mois.
            ->when($filter !== 'unpaid', fn (Builder $query) => $query->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()]))
            ->when($filter === 'unpaid', fn (Builder $query) => $query->whereNull('cancelled_at')->whereColumn('paid_amount', '<', 'amount'))
            ->when($filter === 'cancelled', fn (Builder $query) => $query->whereNotNull('cancelled_at'))
            ->when($customerId, fn (Builder $query) => $query->where('customer_id', $customerId))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('number', 'like', $like)
                    ->orWhere('label', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->withTrashed()->where('name', 'like', $like)));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(500)
            ->get();
    }

    public function totalDue(CarbonImmutable $month): int
    {
        return (int) Revenue::query()
            ->whereNull('cancelled_at')
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->sum('amount');
    }

    public function totalCollected(CarbonImmutable $month): int
    {
        return (int) RevenuePayment::query()
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->whereHas('revenue', fn (Builder $query) => $query->whereNull('cancelled_at'))
            ->sum('amount');
    }

    public function totalReceivable(): int
    {
        return (int) Revenue::query()
            ->whereNull('cancelled_at')
            ->sum(DB::raw('amount - paid_amount'));
    }

    public function findOrFail(int $id): Revenue
    {
        return Revenue::query()
            ->with(['customer', 'product.species', 'animal.species', 'target', 'payments.creator', 'creator', 'canceller'])
            ->findOrFail($id);
    }

    public function lockForUpdate(int $id): Revenue
    {
        return Revenue::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Revenue
    {
        $revenue = new Revenue;
        $revenue->forceFill($attributes)->save();

        return $revenue;
    }

    public function apply(Revenue $revenue, array $attributes): void
    {
        $revenue->forceFill($attributes)->save();
    }

    public function nextSequence(int $year): int
    {
        // CAST pour l'ordre numérique ; verrou contre deux saisies simultanées.
        $max = DB::table('revenues')
            ->where('number', 'like', "REC-{$year}-%")
            ->lockForUpdate()
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(number, '-', -1) AS UNSIGNED)) as max_sequence")
            ->value('max_sequence');

        return ((int) $max) + 1;
    }

    public function addPayment(Revenue $revenue, array $attributes): RevenuePayment
    {
        return $revenue->payments()->create($attributes);
    }

    public function deletePayment(RevenuePayment $payment): void
    {
        $payment->delete();
    }

    public function paidAmount(Revenue $revenue): int
    {
        return (int) RevenuePayment::query()->where('revenue_id', $revenue->id)->sum('amount');
    }

    public function references(Model $model): bool
    {
        $query = Revenue::query();

        match (true) {
            $model instanceof Customer => $query->where('customer_id', $model->getKey()),
            $model instanceof Product => $query->where('product_id', $model->getKey()),
            $model instanceof Animal => $query->where(fn (Builder $q) => $q
                ->where('animal_id', $model->getKey())
                ->orWhere(fn (Builder $t) => $t->where('target_type', $model->getMorphClass())->where('target_id', $model->getKey()))),
            default => $query->where('target_type', $model->getMorphClass())->where('target_id', $model->getKey()),
        };

        return $query->exists();
    }
}
