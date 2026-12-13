<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-lg sm:text-xl text-white">Catálogo arancelario</h2>
    </x-slot>

    <x-ui.container>
        @if($hasBook)
            <x-ui.card glassmorphism="true" padding="sm" class="mb-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3 px-1">
                    <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-white/90 underline underline-offset-4">Volver al dashboard</a>
                    <a href="{{ route('admin.tariff-catalog.book').'/' }}" target="_blank" rel="noopener" class="glass-button glass-button-sm">Abrir libro en otra pestaña</a>
                </div>
                <iframe title="Libro digital del Arancel del Ecuador" src="{{ route('admin.tariff-catalog.book').'/' }}"
                    allow="clipboard-write" class="block w-full rounded-xl border border-white/20 theme-surface" style="height: max(620px, 78dvh)"></iframe>
            </x-ui.card>
            <details class="mb-6" @if(array_filter($filters)) open @endif>
                <summary class="mb-4 cursor-pointer text-white/90">Consulta por código y nivel</summary>
        @endif
        <x-ui.card glassmorphism="true" padding="lg" class="mb-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <a href="{{ route('dashboard') }}" class="text-sm text-white/80 underline">Volver al dashboard</a>
                    <h1 class="mt-2 text-2xl sm:text-3xl font-bold text-white">Arancel del Ecuador</h1>
                    <p class="mt-2 text-white/80">Resolución COMEX 002-2023 · Catálogo de referencia.</p>
                </div>
                @if($hasPdf)
                    <a href="{{ route('admin.tariff-catalog.document') }}" target="_blank" rel="noopener" class="glass-button glass-button-sm">Abrir PDF original</a>
                @else
                    <a href="https://www.produccion.gob.ec/wp-content/uploads/2023/03/Resolucio%CC%81n-002-2023-1.pdf" target="_blank" rel="noopener" class="glass-button glass-button-sm">Abrir resolución oficial</a>
                @endif
            </div>

            @if($parent)
                <div class="mt-5 rounded-lg border border-white/20 p-4 text-white">
                    <p><strong>{{ $parent->code }}</strong> · {{ $parent->description }}</p>
                    <a href="{{ route('admin.tariff-catalog.index') }}" class="mt-2 inline-block text-sm underline">Volver al catálogo completo</a>
                </div>
            @endif

            <form method="GET" action="{{ route('admin.tariff-catalog.index') }}" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @if($parent)
                    <input type="hidden" name="parent" value="{{ $parent->code }}">
                @endif
                <div class="sm:col-span-2">
                    <x-input-label for="q" value="Código o descripción" class="text-white/90 mb-2" />
                    <x-text-input type="search" id="q" name="q" maxlength="100" placeholder="Ej. 84.71 o máquinas portátiles"
                        class="auth-form-input w-full" :value="$filters['q'] ?? ''" />
                </div>
                <div>
                    <x-input-label for="chapter" value="Capítulo" class="text-white/90 mb-2" />
                    <select id="chapter" name="chapter" class="auth-form-input w-full">
                        <option value="">Todos los capítulos</option>
                        @foreach($chapters as $chapter)
                            <option value="{{ $chapter }}" @selected(($filters['chapter'] ?? '') === $chapter)>Capítulo {{ $chapter }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="level" value="Nivel" class="text-white/90 mb-2" />
                    <select id="level" name="level" class="auth-form-input w-full">
                        <option value="">Todos los niveles</option>
                        @foreach($levels as $length => $label)
                            <option value="{{ $length }}" @selected(($filters['level'] ?? '') === (string) $length)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                    <button type="submit" class="glass-button glass-button-sm">Buscar</button>
                    <a href="{{ route('admin.tariff-catalog.index') }}" class="text-sm text-white/80 underline">Limpiar filtros</a>
                </div>
            </form>
            @foreach($errors->all() as $error)
                <p class="mt-2 text-sm text-red-200">{{ $error }}</p>
            @endforeach
        </x-ui.card>

        <x-ui.card glassmorphism="true" padding="lg" class="mb-6">
            <h2 class="mb-4 text-xl font-semibold text-white">
                {{ number_format($entries->total(), 0, ',', '.') }} {{ $entries->total() === 1 ? 'entrada' : 'entradas' }}
            </h2>
            <div class="space-y-3">
                @forelse($entries as $entry)
                    <article class="rounded-lg border border-white/20 bg-white/5 p-4 text-white">
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <h3 class="font-mono text-lg font-semibold">{{ $entry->display_code }}</h3>
                            <span class="text-sm text-white/70">{{ $levels[strlen($entry->code)] }}</span>
                        </div>
                        <p class="mt-1 leading-relaxed">{{ $entry->description }}</p>
                        <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-white/80">
                            @if($entry->unit !== null)
                                <div class="flex gap-1"><dt>Unidad:</dt><dd>{{ $entry->unit }}</dd></div>
                            @endif
                            @if($entry->duty !== null)
                                <div class="flex gap-1"><dt>Arancel de referencia:</dt><dd>{{ $entry->duty }}</dd></div>
                            @endif
                        </dl>
                        @if($entry->context || $entry->notes)
                            <details class="mt-2 text-sm text-white/80">
                                <summary class="cursor-pointer underline">Contexto y observaciones</summary>
                                @if($entry->context)
                                    <p class="mt-2">{{ $entry->context }}</p>
                                @endif
                                @if($entry->notes)
                                    <p class="mt-2"><strong>Observaciones:</strong> {{ $entry->notes }}</p>
                                @endif
                            </details>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-4 text-sm">
                            @if(strlen($entry->code) < 10)
                                <a class="underline" href="{{ route('admin.tariff-catalog.index', ['parent' => $entry->code]) }}">Ver subpartidas</a>
                            @endif
                            @if($hasPdf)
                                <a href="{{ route('admin.tariff-catalog.document') }}#page={{ $entry->page }}" target="_blank" rel="noopener" class="text-white/80 underline">Ver página {{ $entry->page }} del PDF</a>
                            @else
                                <span class="text-white/70">Página {{ $entry->page }} del documento importado</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-white/80">No hay entradas que coincidan con estos filtros.</p>
                @endforelse
            </div>

            @if($entries->hasPages())
                <div class="mt-6">{{ $entries->links() }}</div>
            @endif
        </x-ui.card>
        @if($hasBook)
            </details>
        @endif
    </x-ui.container>
</x-app-layout>
