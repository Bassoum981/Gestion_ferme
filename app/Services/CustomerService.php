<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Exceptions\Domain\EntityInUseException;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Règles métier des clients.
 */
class CustomerService
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    /**
     * @param  array{name: string, phone: ?string, type: CustomerType, address: ?string, notes: ?string}  $data
     */
    public function create(array $data): Customer
    {
        return $this->customers->create($this->normalize($data));
    }

    /**
     * @param  array{name: string, phone: ?string, type: CustomerType, address: ?string, notes: ?string}  $data
     */
    public function update(Customer $customer, array $data): Customer
    {
        return $this->customers->update($customer, $this->normalize($data));
    }

    /**
     * Archivage refusé si le client a des recettes : elles restent rattachées à lui.
     *
     * @throws EntityInUseException
     */
    public function archive(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            if ($this->customers->isInUse($customer)) {
                throw EntityInUseException::for($customer->name);
            }

            $this->customers->delete($customer);
        });
    }

    /**
     * @param  array{name: string, phone: ?string, type: CustomerType, address: ?string, notes: ?string}  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $clean = fn (?string $value): ?string => ($value = trim((string) $value)) === '' ? null : $value;

        return [
            'name' => trim($data['name']),
            'phone' => $clean($data['phone']),
            'type' => $data['type'],
            'address' => $clean($data['address']),
            'notes' => $clean($data['notes']),
        ];
    }
}
