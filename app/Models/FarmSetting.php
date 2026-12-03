<?php

namespace App\Models;

use App\Models\Concerns\LogsBusinessActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Réglages de la ferme (ligne unique) : mentions des factures.
 *
 * @property int $id
 * @property string $farm_name
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $tax_id NIF
 * @property string|null $trade_register RCCM
 * @property string|null $invoice_footer
 */
class FarmSetting extends Model
{
    use LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [
        'farm_name',
        'address',
        'phone',
        'email',
        'tax_id',
        'trade_register',
        'invoice_footer',
    ];
}
