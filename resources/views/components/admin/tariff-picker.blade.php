@props(['product' => null])

@php($selectedCode = old('tariff_entry_code', $product?->tariff_entry_code))
<div class="space-y-4" data-tariff-picker="{{ route('admin.tariff-catalog.search') }}">
    <div>
        <x-input-label for="tariff_search" value="Buscar partida o subpartida" class="text-white/90 mb-2" />
        <x-text-input id="tariff_search" type="search" class="auth-form-input" maxlength="100"
            placeholder="Ej. 84.71, 8471.30.00.00 o portátil" autocomplete="off"
            aria-describedby="tariff_help" aria-controls="tariff_results" />
        <p id="tariff_help" class="mt-1 text-xs text-white/70">
            Arancel COMEX 002-2023 de referencia. Elegir una subpartida no modifica las tasas del producto.
        </p>
        <p class="mt-2 text-sm text-white/80" data-tariff-status role="status"></p>
        <ul id="tariff_results" class="space-y-2 max-h-72 overflow-y-auto" data-tariff-results></ul>
        <input type="hidden" name="tariff_entry_code" value="{{ $selectedCode }}" data-tariff-code>
        <x-input-error class="mt-2" :messages="$errors->get('tariff_entry_code')" />
        <div class="mt-2 space-y-2" data-tariff-selection @if(! $selectedCode) hidden @endif>
            <p class="text-sm text-white/90" data-tariff-selected-text>
                Subpartida vinculada al catálogo
            </p>
            <button type="button" class="text-sm text-white underline" data-tariff-clear>Quitar vínculo y editar códigos</button>
        </div>
    </div>

    <div>
        <x-input-label for="arancel_code" value="Código NANDINA (8 dígitos)" class="text-white/90 mb-2" />
        <x-text-input id="arancel_code" name="arancel_code" type="text" class="auth-form-input"
            :value="old('arancel_code', $product?->arancel_code)" placeholder="Ej. 8471.30.00"
            :readonly="(bool) $selectedCode" />
        <x-input-error class="mt-2" :messages="$errors->get('arancel_code')" />
    </div>

    <div>
        <x-input-label for="arancel_subpartida" value="Subpartida nacional (10 dígitos)" class="text-white/90 mb-2" />
        <x-text-input id="arancel_subpartida" name="arancel_subpartida" type="text" class="auth-form-input"
            :value="old('arancel_subpartida', $product?->arancel_subpartida)" placeholder="Ej. 8471.30.00.00"
            :readonly="(bool) $selectedCode" />
        <x-input-error class="mt-2" :messages="$errors->get('arancel_subpartida')" />
    </div>
</div>

@once
    <script src="{{ asset('js/admin-tariff-picker.js') }}" defer></script>
@endonce
