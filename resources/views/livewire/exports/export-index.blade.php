<div>
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" wire:navigate class="text-xs font-semibold uppercase tracking-wider text-gold-600 hover:underline dark:text-gold-400">Tableau de bord</a>
            <h1 class="mt-1 text-xl font-semibold tracking-tight">Exports CSV</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Fichiers pour Excel : séparateur « ; », montants en FCFA.</p>
        </div>
    </header>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div>
                <x-input-label for="from" value="Du" />
                <x-text-input wire:model.live="from" id="from" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('from')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="to" value="Au" />
                <x-text-input wire:model.live="to" id="to" type="date" max="{{ today()->toDateString() }}" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('to')" class="mt-2" />
            </div>
        </div>

        <ul class="divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
            @foreach (\App\Enums\ExportType::cases() as $type)
                <li class="flex items-center justify-between gap-4 px-4 py-3">
                    <span class="text-sm font-medium">{{ $type->label() }}</span>
                    @if ($errors->isEmpty())
                        <a href="{{ route('exports.download', ['type' => $type->value, 'du' => $from, 'au' => $to]) }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Télécharger</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
