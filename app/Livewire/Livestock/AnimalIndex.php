<?php

namespace App\Livewire\Livestock;

use App\Enums\AnimalStatus;
use App\Enums\Sex;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Livestock\AnimalForm;
use App\Models\Animal;
use App\Models\Herd;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Services\AnimalService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Liste des animaux (filtres statut, cheptel, recherche) et création d'une fiche (admin).
 * Aucun montant n'est affiché ici (liste visible des trois rôles).
 *
 * @property-read Collection<int, Animal> $animals
 * @property-read Collection<int, Herd> $herds
 * @property-read Collection<int, Animal> $mothers
 * @property-read Collection<int, Animal> $fathers
 */
#[Layout('layouts.app')]
#[Title('Animaux')]
class AnimalIndex extends Component
{
    public AnimalForm $form;

    public bool $showForm = false;

    /** '' = tous ; valeur inconnue = tous (AnimalStatus::tryFrom). */
    #[Url(as: 'statut')]
    public string $status = 'active';

    /** 0 = tous les cheptels. */
    #[Url(as: 'cheptel')]
    public int $herdFilter = 0;

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Animal::class);
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function animals(): Collection
    {
        $search = trim(mb_substr($this->search, 0, 50));

        return app(AnimalRepositoryInterface::class)->list(
            AnimalStatus::tryFrom($this->status),
            $this->herdFilter ?: null,
            $search === '' ? null : $search,
        );
    }

    /**
     * @return Collection<int, Herd>
     */
    #[Computed]
    public function herds(): Collection
    {
        return app(HerdRepositoryInterface::class)->all();
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function mothers(): Collection
    {
        return $this->breeders(Sex::Female);
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function fathers(): Collection
    {
        return $this->breeders(Sex::Male);
    }

    public function create(): void
    {
        $this->authorize('create', Animal::class);

        $this->form->reset();
        $this->resetValidation();
        $this->form->herd_id = $this->herdFilter ?: $this->herds->first()?->id;
        $this->showForm = true;
    }

    public function save(AnimalService $service): void
    {
        $this->authorize('create', Animal::class);

        $this->form->creating()->validate();

        try {
            $animal = $service->create($this->form->toData() + ['herd_id' => (int) $this->form->herd_id]);
        } catch (BusinessRuleException $exception) {
            $this->addError('form.tag_number', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        session()->flash('notify', "Animal {$animal->tag_number} enregistré.");
        $this->redirectRoute('livestock.animals.show', ['animal' => $animal->id], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.livestock.animal-index');
    }

    /**
     * Parents possibles : animaux de l'espèce du cheptel choisi dans le formulaire.
     *
     * @return Collection<int, Animal>
     */
    private function breeders(Sex $sex): Collection
    {
        $herd = $this->herds->firstWhere('id', (int) $this->form->herd_id);

        return $herd ? app(AnimalRepositoryInterface::class)->breeders($herd->species_id, $sex) : new Collection;
    }
}
