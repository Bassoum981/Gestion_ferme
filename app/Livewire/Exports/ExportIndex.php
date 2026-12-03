<?php

namespace App\Livewire\Exports;

use App\Enums\Permission;
use Illuminate\Contracts\View\View;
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

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->from) !== 1) {
            $this->from = today()->startOfMonth()->toDateString();
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->to) !== 1) {
            $this->to = today()->toDateString();
        }
    }

    /**
     * Période revalidée à chaque changement : les liens ne s'affichent que si elle est valide.
     */
    public function updated(): void
    {
        $this->authorize(Permission::FinanceView->value);

        $this->validate([
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], attributes: ['from' => 'début', 'to' => 'fin']);
    }

    public function render(): View
    {
        return view('livewire.exports.export-index');
    }
}
