<x-filament-panels::page>
    <div class="space-y-6">

    {{-- RESUMEN GENERAL --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-sm text-gray-500">Piezas reservadas</p>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ number_format($this->getReservationSummary()['reserved']) }}
            </h2>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-sm text-gray-500">Piezas coordinadas</p>
            <h2 class="text-2xl font-bold text-success-600">
                {{ number_format($this->getReservationSummary()['coordinated']) }}
            </h2>
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-sm text-gray-500">Pendientes</p>
            <h2 class="text-2xl font-bold text-warning-600">
                {{ number_format($this->getReservationSummary()['pending']) }}
            </h2>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-sm text-gray-500">Piezas excedidas</p>

            <h2 class="text-2xl font-bold text-danger-600">
                {{ number_format($this->getReservationSummary()['excess']) }}
            </h2>

            <p class="text-xs text-gray-500 mt-1">
                Piezas por encima de la reserva
            </p>
        </div>

    </div>

    {{-- DETALLE POR CLIENTE --}}
    <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">

        <div class="p-5 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                Proyección por cliente
            </h3>
            <p class="text-sm text-gray-500">
                Comparación entre las piezas reservadas y coordinadas.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">

                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3 text-center">Reservadas</th>
                        <th class="px-5 py-3 text-center">Coordinadas</th>
                        <th class="px-5 py-3 text-center">Pendientes</th>
                        <th class="px-5 py-3 text-center">Avance</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                    @forelse ($this->getReservationDetails() as $reservation)

                        <tr>
                            <td class="px-5 py-4 font-medium">
                                {{ $reservation['client'] }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                {{ number_format($reservation['reserved']) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                {{ number_format($reservation['coordinated']) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                {{ number_format($reservation['pending']) }}
                            </td>

                            <td class="px-5 py-4 min-w-40">

                                <div class="flex justify-between mb-1">
                                    <span class="font-medium">
                                        {{ number_format($reservation['percentage'], 1) }}%
                                    </span>
                                </div>

                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">

                                    <div
                                        class="h-2 rounded-full {{ $reservation['excess'] > 0 ? 'bg-danger-500' : 'bg-success-500' }}"
                                        style="width: {{ min($reservation['percentage'], 100) }}%"
                                    ></div>

                                </div>

                                @if ($reservation['excess'] > 0)
                                    <span class="text-xs text-danger-600">
                                        Excedente: {{ number_format($reservation['excess']) }}
                                    </span>
                                @endif

                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-500">
                                No hay reservas registradas para este contenedor.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

    </div>

</div>
</x-filament-panels::page>
