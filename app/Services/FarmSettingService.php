<?php

namespace App\Services;

use App\Models\FarmSetting;
use App\Repositories\Contracts\FarmSettingRepositoryInterface;

/**
 * Réglages de la ferme : mentions imprimées sur les factures (toutes facultatives sauf le nom).
 */
class FarmSettingService
{
    public function __construct(
        private readonly FarmSettingRepositoryInterface $settings,
    ) {}

    public function get(): FarmSetting
    {
        return $this->settings->get();
    }

    /**
     * @param  array{farm_name: string, address: ?string, phone: ?string, email: ?string, tax_id: ?string, trade_register: ?string, invoice_footer: ?string}  $data
     */
    public function update(array $data): FarmSetting
    {
        $clean = fn (?string $value): ?string => ($value = trim((string) $value)) === '' ? null : $value;

        return $this->settings->update([
            'farm_name' => trim($data['farm_name']),
            'address' => $clean($data['address']),
            'phone' => $clean($data['phone']),
            'email' => $clean($data['email']),
            'tax_id' => $clean($data['tax_id']),
            'trade_register' => $clean($data['trade_register']),
            'invoice_footer' => $clean($data['invoice_footer']),
        ]);
    }
}
