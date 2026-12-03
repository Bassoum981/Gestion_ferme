<?php

namespace App\Livewire\Sales;

use App\Enums\PaymentMethod;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Concerns\WithCostTargets;
use App\Livewire\Forms\Sales\PaymentForm;
use App\Livewire\Forms\Sales\RevenueForm;
use App\Models\Customer;
use App\Models\Revenue;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\RevenueRepositoryInterface;
use App\Services\RevenueService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Fiche d'une recette : correction (client, montant, libellé, imputation), encaissements,
 * suppression d'un encaissement et annulation (admin). Annulée : lecture seule.
 *
 * @property-read Revenue $revenue
 * @property-read Collection<int, Customer> $customers
 */
#[Layout('layouts.app')]
#[Title('Recette')]
class RevenueShow extends Component
{
    use WithCostTargets;

    #[Locked]
    public int $revenueId;

    public RevenueForm $form;

    public bool $showForm = false;

    public PaymentForm $payment;

    public bool $showPayment = false;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function mount(int $revenue): void
    {
        $this->revenueId = $revenue;
        $this->authorize('view', $this->revenue);
    }

    #[Computed]
    public function revenue(): Revenue
    {
        return app(RevenueRepositoryInterface::class)->findOrFail($this->revenueId);
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return app(CustomerRepositoryInterface::class)->list();
    }

    public function edit(): void
    {
        $this->authorize('update', $this->revenue);

        $this->resetValidation();
        $this->form->fillFrom($this->revenue);
        $this->showForm = true;
    }

    public function save(RevenueService $service): void
    {
        $this->authorize('update', $this->revenue);

        // Les propriétés protégées d'un Form ne survivent pas d'une requête à l'autre : on refixe
        // le mode correction et la nature de la recette (venue de la base, jamais du client).
        $this->form->forEditing($this->revenue->kind);
        $this->form->validate();
        $data = $this->form->toData();

        $this->attempt(fn () => $service->update($this->revenue, [
            'customer_id' => $data['customer_id'],
            'amount' => $data['amount'],
            'label' => $data['label'],
            'description' => $data['description'],
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
        ]), 'form.amount', function (): void {
            $this->showForm = false;
            $this->dispatch('notify', message: 'Recette modifiée.');
        });
    }

    public function openPayment(): void
    {
        $this->authorize('recordPayment', $this->revenue);

        $this->payment->reset();
        $this->resetValidation();
        $this->payment->date = today()->toDateString();
        $this->payment->amount = $this->revenue->remainingAmount() ?: null;
        $this->payment->method = PaymentMethod::Cash->value;
        $this->showPayment = true;
    }

    public function savePayment(RevenueService $service): void
    {
        $this->authorize('recordPayment', $this->revenue);
        $this->payment->validate();

        $this->attempt(fn () => $service->recordPayment(
            $this->revenue,
            $this->payment->parsedDate(),
            (int) $this->payment->amount,
            PaymentMethod::from($this->payment->method),
            $this->payment->reference,
        ), 'payment.amount', function (): void {
            $this->showPayment = false;
            $this->dispatch('notify', message: 'Encaissement enregistré.');
        });
    }

    public function deletePayment(int $paymentId, RevenueService $service): void
    {
        $this->authorize('deletePayment', $this->revenue);
        // L'identifiant vient du client : l'encaissement doit appartenir à la recette affichée.
        $payment = $this->revenue->payments->firstWhere('id', $paymentId);
        abort_if($payment === null, 404);

        try {
            $service->deletePayment($payment);
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');

            return;
        }

        unset($this->revenue);
        $this->dispatch('notify', message: 'Encaissement supprimé.');
    }

    public function openCancel(): void
    {
        $this->authorize('cancel', $this->revenue);

        $this->resetValidation();
        $this->cancelReason = '';
        $this->showCancel = true;
    }

    public function cancel(RevenueService $service): void
    {
        $this->authorize('cancel', $this->revenue);
        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], attributes: ['cancelReason' => 'motif']);

        $this->attempt(fn () => $service->cancel($this->revenue, $this->cancelReason), 'cancelReason', function (): void {
            $this->showCancel = false;
            $this->dispatch('notify', message: 'Recette annulée.');
        });
    }

    public function render(): View
    {
        return view('livewire.sales.revenue-show');
    }

    /**
     * Exécute une opération du service : erreur métier affichée sur le champ, sinon
     * rafraîchissement de la fiche et suite éventuelle.
     */
    private function attempt(callable $operation, string $errorKey, ?callable $then = null): void
    {
        try {
            $operation();
        } catch (BusinessRuleException $exception) {
            $this->addError($errorKey, $exception->getMessage());

            return;
        }

        unset($this->revenue);
        if ($then !== null) {
            $then();
        }
    }
}
