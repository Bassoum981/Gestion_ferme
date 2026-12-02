<?php

namespace App\Services;

use App\Exceptions\Domain\EntityInUseException;
use App\Models\Supplier;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des fournisseurs.
 */
class SupplierService
{
    public function __construct(
        private readonly SupplierRepositoryInterface $suppliers,
    ) {}

    /**
     * @param  array{name: string, phone: ?string, notes: ?string}  $data
     */
    public function create(array $data): Supplier
    {
        return $this->suppliers->create($this->normalize($data));
    }

    /**
     * @param  array{name: string, phone: ?string, notes: ?string}  $data
     */
    public function update(Supplier $supplier, array $data): Supplier
    {
        return $this->suppliers->update($supplier, $this->normalize($data));
    }

    /**
     * Archivage refusé si le fournisseur figure sur des dépenses (preuve en cas de litige).
     *
     * @throws EntityInUseException
     */
    public function archive(Supplier $supplier): void
    {
        DB::transaction(function () use ($supplier): void {
            if ($this->suppliers->isInUse($supplier)) {
                throw EntityInUseException::for($supplier->name);
            }

            $this->suppliers->delete($supplier);
        });
    }

    /**
     * @param  array{name: string, phone: ?string, notes: ?string}  $data
     * @return array{name: string, phone: ?string, notes: ?string}
     */
    private function normalize(array $data): array
    {
        $clean = fn (?string $value): ?string => ($value = trim((string) $value)) === '' ? null : $value;

        return ['name' => trim($data['name']), 'phone' => $clean($data['phone']), 'notes' => $clean($data['notes'])];
    }
}
