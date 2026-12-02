{{--
    Panneau latéral pour les formulaires (plein écran sur mobile, 28rem sur desktop).
    Usage : <x-slide-over wire:model="showForm" title="…"> … </x-slide-over>
    L'état ouvert / fermé est synchronisé avec la propriété Livewire passée en wire:model.
--}}
@props(['title'])

<div
    x-data="{ open: @entangle($attributes->wire('model')) }"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    class="relative z-50"
    style="display: none;"
    role="dialog"
    aria-modal="true"
>
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-forest-950/60" @click="open = false"></div>

    <div
        x-show="open"
        x-transition:enter="transform transition duration-200"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-xl dark:bg-gray-900"
    >
        <div class="flex h-14 items-center justify-between border-b border-gray-200 px-4 dark:border-gray-800">
            <h2 class="text-base font-semibold">{{ $title }}</h2>
            <button type="button" @click="open = false" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="Fermer">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-4">
            {{ $slot }}
        </div>
    </div>
</div>
