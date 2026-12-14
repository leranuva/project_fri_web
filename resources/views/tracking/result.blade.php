<x-guest-layout seo-title="Información de cargas LCL & Paquetes | Flat Rate Imports">
    <div class="min-h-screen flex flex-col" style="padding-top: 0;">
        <x-ui.container>
            <div class="max-w-4xl mx-auto py-8 sm:py-12">
                {{-- Botón para volver a buscar --}}
                <div class="mb-6">
                    <a 
                        href="{{ route('tracking.index') }}"
                        class="inline-flex items-center gap-2 text-white/80 hover:text-white transition-colors"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        Volver a buscar
                    </a>
                </div>

                <x-ui.card glassmorphism="true" padding="lg" class="mb-6">
                    <div class="text-center mb-6">
                        <h1 class="text-3xl sm:text-4xl font-bold text-white mb-2">
                            Información de cargas LCL &amp; Paquetes
                        </h1>
                        <div class="text-white/80 text-lg" x-data="{ copied: false }">
                            <p>Número de seguimiento</p>
                            <strong class="text-white" x-ref="trackingNumber">{{ $trackingNumber }}</strong>
                            <button type="button" class="ml-2 underline text-sm"
                                x-on:click="navigator.clipboard.writeText($refs.trackingNumber.textContent).then(() => copied = true).catch(() => copied = false)"
                                x-text="copied ? 'Copiado' : 'Copiar'">Copiar</button>
                        </div>
                        @if (!empty($carrier))
                            <p class="mt-2 text-white/80">{{ $carrier }}</p>
                        @endif
                    </div>

                    {{-- Estado del paquete --}}
                    <div class="mb-6">
                        <div class="flex items-center justify-center gap-3 mb-4">
                            @php
                                $statusColors = [
                                    'pending' => 'bg-yellow-500/20 text-yellow-300 border-yellow-500/50',
                                    'in_transit' => 'bg-blue-500/20 text-blue-300 border-blue-500/50',
                                    'received' => 'bg-green-500/20 text-green-300 border-green-500/50',
                                    'in_customs' => 'bg-orange-500/20 text-orange-300 border-orange-500/50',
                                    'delivered' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/50',
                                ];
                                $statusLabels = [
                                    'pending' => 'Pendiente',
                                    'in_transit' => 'En Tránsito',
                                    'transit' => 'En tránsito',
                                    'pickup' => 'En reparto',
                                    'undelivered' => 'Intento de entrega',
                                    'exception' => 'Incidencia',
                                    'expired' => 'Sin actualizaciones',
                                    'notfound' => 'Sin información del transportista',
                                    'received' => 'Recibido',
                                    'in_customs' => 'En Aduana',
                                    'delivered' => 'Entregado',
                                ];
                                $color = $statusColors[$status] ?? 'bg-gray-500/20 text-gray-300 border-gray-500/50';
                                $label = $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status));
                            @endphp
                            <span class="px-4 py-2 rounded-lg border {{ $color }} font-semibold text-lg">
                                {{ $label }}
                            </span>
                        </div>
                    </div>

                    <section class="mb-6 border-t border-white/20 pt-5 text-white">
                        <h2 class="mb-3 text-xl font-semibold">Datos del envío</h2>
                        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($shipmentDetails as $label => $value)
                                <div class="rounded-lg border border-white/20 bg-white/5 p-3">
                                    <dt class="text-sm text-white/80">{{ $label }}</dt>
                                    <dd class="font-semibold">{{ $value ?? 'No registrado' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    @if (!empty($events))
                        @php($latest = $events[0])
                        <section class="border-t border-white/20 pt-5 text-white">
                            <h2 class="text-xl font-semibold mb-2">Última actualización</h2>
                            <p class="font-medium">{{ $latest['description'] }}</p>
                            @if ($latest['location'])
                                <p>{{ $latest['location'] }}</p>
                            @endif
                            @if ($latest['date'])
                                <p>{{ $latest['date'] }}</p>
                            @endif
                        </section>
                        <details class="mt-6 text-white">
                            <summary class="cursor-pointer font-semibold underline">Ver todo el historial de seguimiento</summary>
                            <ol class="mt-3 divide-y divide-white/20">
                                @foreach ($events as $event)
                                    <li class="py-3">
                                        <p class="font-medium">{{ $event['description'] }}</p>
                                        @if ($event['location'])
                                            <p>{{ $event['location'] }}</p>
                                        @endif
                                        @if ($event['date'])
                                            <p>{{ $event['date'] }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @else
                        <p class="text-white/80">Todavía no hay movimientos disponibles para este envío.</p>
                    @endif
                </x-ui.card>
            </div>
        </x-ui.container>
    </div>
</x-guest-layout>
