<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-white">Informe arancelario de productos</h2>
    </x-slot>

    <x-ui.container>
        <x-ui.card glassmorphism="true" padding="lg" class="mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <a href="{{ route('dashboard') }}" class="text-sm text-white/80 underline">Volver al dashboard</a>
                    <h1 class="mt-2 text-2xl font-bold text-white sm:text-3xl">Productos pendientes de clasificación</h1>
                    <p class="mt-2 text-white/80">Fichas activas del cotizador que requieren documentación o tienen campos arancelarios sin completar.</p>
                </div>
                <a href="{{ route('admin.tariff-catalog.index') }}" class="glass-button glass-button-sm">Consultar catálogo COMEX</a>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('admin.tariff-report.index', ['status' => 'review']) }}" class="rounded-lg border border-white/20 bg-white/5 p-4 text-white">
                    <strong class="block text-2xl">{{ $counts['review'] }}</strong>
                    <span>Pendientes de la revisión técnica</span>
                </a>
                <a href="{{ route('admin.tariff-report.index', ['status' => 'missing']) }}" class="rounded-lg border border-white/20 bg-white/5 p-4 text-white">
                    <strong class="block text-2xl">{{ $counts['missing'] }}</strong>
                    <span>Sin código arancelario o subpartida</span>
                </a>
            </div>

            <form method="GET" action="{{ route('admin.tariff-report.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
                <div class="min-w-0 flex-1">
                    <x-input-label for="q" value="Producto, SKU o código" />
                    <x-text-input type="search" id="q" name="q" maxlength="120" class="auth-form-input w-full" :value="$filters['q'] ?? ''" />
                </div>
                @if(!empty($filters['status']))
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif
                <button type="submit" class="glass-button glass-button-sm">Buscar</button>
                <a href="{{ route('admin.tariff-report.index') }}" class="text-sm text-white/80 underline">Ver todo</a>
            </form>
        </x-ui.card>

        <x-ui.card glassmorphism="true" padding="lg" class="mb-6">
            <h2 class="mb-4 text-xl font-semibold text-white">{{ $rows->count() }} {{ $rows->count() === 1 ? 'ficha' : 'fichas' }}</h2>
            <div class="space-y-3">
                @forelse($rows as $row)
                    @php($product = $row['product'])
                    <article class="rounded-lg border border-white/20 bg-white/5 p-4 text-white">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="font-semibold">{{ $product->name }}</h3>
                                <p class="break-words text-sm text-white/70">SKU {{ $product->key }}</p>
                            </div>
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-white/90 underline" aria-label="Editar ficha de {{ $product->name }}">Editar ficha</a>
                        </div>
                        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                            <div><dt class="text-white/70">Código arancelario registrado</dt><dd class="font-mono">{{ $product->arancel_code ?: 'Sin registrar' }}</dd></div>
                            <div><dt class="text-white/70">Subpartida registrada</dt><dd class="font-mono">{{ $product->arancel_subpartida ?: 'Sin registrar' }}</dd></div>
                        </dl>
                        @if($row['classification'])
                            <p class="mt-2 text-sm text-white/80"><strong>Descripción COMEX</strong> {{ $row['classification'] }}</p>
                        @endif
                        <p class="mt-3"><strong>Problema identificado</strong> {{ $row['problem'] }}</p>
                        <p class="mt-2 text-white/90"><strong>Dato que falta</strong> {{ $row['needed'] }}</p>
                    </article>
                @empty
                    <p class="text-white/80">No hay fichas que coincidan con el filtro.</p>
                @endforelse
            </div>
        </x-ui.card>
    </x-ui.container>
</x-app-layout>
