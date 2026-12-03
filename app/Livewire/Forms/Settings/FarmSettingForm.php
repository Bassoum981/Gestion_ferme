<?php

namespace App\Livewire\Forms\Settings;

use App\Models\FarmSetting;
use Livewire\Form;

/**
 * Mentions de la ferme imprimées sur les factures.
 */
class FarmSettingForm extends Form
{
    public string $farm_name = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $tax_id = '';

    public string $trade_register = '';

    public string $invoice_footer = '';

    public function fillFrom(FarmSetting $settings): void
    {
        $this->farm_name = $settings->farm_name;
        $this->address = (string) $settings->address;
        $this->phone = (string) $settings->phone;
        $this->email = (string) $settings->email;
        $this->tax_id = (string) $settings->tax_id;
        $this->trade_register = (string) $settings->trade_register;
        $this->invoice_footer = (string) $settings->invoice_footer;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'farm_name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'trade_register' => ['nullable', 'string', 'max:50'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'farm_name' => 'nom de la ferme', 'address' => 'adresse', 'phone' => 'téléphone', 'email' => 'e-mail',
            'tax_id' => 'NIF', 'trade_register' => 'RCCM', 'invoice_footer' => 'pied de facture',
        ];
    }

    /**
     * @return array{farm_name: string, address: ?string, phone: ?string, email: ?string, tax_id: ?string, trade_register: ?string, invoice_footer: ?string}
     */
    public function toData(): array
    {
        return [
            'farm_name' => $this->farm_name,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'tax_id' => $this->tax_id,
            'trade_register' => $this->trade_register,
            'invoice_footer' => $this->invoice_footer,
        ];
    }
}
