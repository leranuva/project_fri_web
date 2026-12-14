<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="cargo_type" value="Tipo de carga" class="mb-2 text-white/90" />
        <input id="cargo_type" name="cargo_type" type="text" maxlength="80"
            class="auth-form-input w-full" placeholder="Ej. Marítima LCL"
            value="{{ old('cargo_type', $package->cargo_type ?? null) }}">
        <x-input-error :messages="$errors->get('cargo_type')" />
    </div>
    <div>
        <x-input-label for="package_count" value="Número de paquetes o bultos" class="mb-2 text-white/90" />
        <input id="package_count" name="package_count" type="number" min="1" max="4294967295" step="1"
            class="auth-form-input w-full" value="{{ old('package_count', $package->package_count ?? null) }}">
        <x-input-error :messages="$errors->get('package_count')" />
    </div>
</div>
<p class="text-sm text-white/70">El tipo de carga, los bultos, el peso y las fechas se muestran en el seguimiento público.</p>
