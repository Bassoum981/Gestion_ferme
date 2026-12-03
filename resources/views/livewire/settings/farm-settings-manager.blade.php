<x-settings.layout title="Ferme" description="Informations imprimées sur les factures. Seuls les champs renseignés apparaissent.">
    <form wire:submit="save" class="max-w-2xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
        <div>
            <x-input-label for="farm_name" value="Nom de la ferme" />
            <x-text-input wire:model="form.farm_name" id="farm_name" class="mt-1 block w-full" maxlength="100" required />
            <x-input-error :messages="$errors->get('form.farm_name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="address" value="Adresse" />
            <x-text-input wire:model="form.address" id="address" class="mt-1 block w-full" maxlength="255" />
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="phone" value="Téléphone" />
                <x-text-input wire:model="form.phone" id="phone" class="mt-1 block w-full" maxlength="50" />
            </div>
            <div>
                <x-input-label for="email" value="E-mail" />
                <x-text-input wire:model="form.email" id="email" type="email" class="mt-1 block w-full" maxlength="100" />
                <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="tax_id" value="NIF" />
                <x-text-input wire:model="form.tax_id" id="tax_id" class="mt-1 block w-full" maxlength="50" />
            </div>
            <div>
                <x-input-label for="trade_register" value="RCCM" />
                <x-text-input wire:model="form.trade_register" id="trade_register" class="mt-1 block w-full" maxlength="50" />
            </div>
        </div>
        <div>
            <x-input-label for="invoice_footer" value="Pied de facture" />
            <x-text-input wire:model="form.invoice_footer" id="invoice_footer" placeholder="Merci pour votre confiance." class="mt-1 block w-full" maxlength="500" />
        </div>
        <div class="flex justify-end border-t border-gray-200 pt-4 dark:border-gray-800">
            <x-primary-button>Enregistrer</x-primary-button>
        </div>
    </form>
</x-settings.layout>
