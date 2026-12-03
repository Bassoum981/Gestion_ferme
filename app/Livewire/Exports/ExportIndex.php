<?php

namespace App\Livewire\Exports;

use App\Enums\Permission;
use App\Http\Controllers\CsvExportController;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Choix de la période des exports CSV (admin). Les téléchargements passent par
 * CsvExportController, qui revalide la période et l'autorisation.
 */
#[Layout('layouts.app')]
#[Title('Exports CSV')]
class ExportIndex extends Component
{
    #[Url(as: 'du')]
    public string $from = '';

    #[Url(as: 'au')]
    public string $to = '';

    public function mount(): void
    {
        $this->authorize(Permission::FinanceView->value);

        // Période venue de l'URL : invalide (format, ordre, futur, plus de 3 ans) → mois en cours,
        // pour ne jamais afficher de liens que le contrôleur refuserait.
        if (Validator::make(['from' => $this->from, 'to' => $this->to], $this->rules())->fails()) {
            $this->from = today()->startOfMonth()->toDateString();
            $this->to = today()->toDateString();
        }
    }

    /**
     * Période revalidée à chaque changement : les liens ne s'affichent que si elle est valide.
     */
    public function updated(): void
    {
        $this->authorize(Permission::FinanceView->value);

        $this->validate($this->rules(), attributes: ['from' => 'début', 'to' => 'fin']);
    }

    /**
     * Mêmes règles que CsvExportController (période inclusive, au plus 3 ans).
     *
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        $maxSpan = function (string $attribute, mixed $value, \Closure $fail): void {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $value);
            $to = CarbonImmutable::createFromFormat('!Y-m-d', $this->to);
            if ($from !== null && $to !== null && $from->diffInDays($to) > CsvExportController::MAX_DAYS) {
                $fail('La période ne peut pas dépasser 3 ans.');
            }
        };

        return [
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to', $maxSpan],
            'to' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    public function render(): View
    {
        return view('livewire.exports.export-index');
    }
}
