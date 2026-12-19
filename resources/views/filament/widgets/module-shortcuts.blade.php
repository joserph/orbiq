
<x-filament-widgets::widget>
    <x-filament::section>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Flights --}}
            <a href="{{ route('filament.admin.resources.flights.index') }}"
                class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="rounded-xl bg-blue-50 p-3 dark:bg-blue-500/10">
                        <x-heroicon-o-paper-airplane class="h-7 w-7 text-blue-600" />
                    </div>
                    <x-heroicon-o-arrow-up-right class="h-5 w-5 text-gray-400 transition group-hover:text-blue-600" />
                </div>
                <h3 class="mt-5 text-lg font-bold text-gray-900 dark:text-white">Flights</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Gestión de carga aérea y coordinaciones.
                </p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-sm font-medium text-blue-600">
                        Vuelos registrados
                    </span>

                    <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-lg font-bold text-blue-700">
                        {{ $flightsCount }}
                    </span>
                </div>
            </a>
            

            {{-- Loads --}}
            <a href="{{ route('filament.admin.resources.loads.index') }}"
                class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-500/10">
                        <x-heroicon-o-cube class="h-7 w-7 text-emerald-600" />
                    </div>
                    <x-heroicon-o-arrow-up-right class="h-5 w-5 text-gray-400 transition group-hover:text-emerald-600" />
                </div>
                <h3 class="mt-5 text-lg font-bold text-gray-900 dark:text-white">Loads</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Contenedores, paletas y Master Invoice.
                </p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-sm font-medium text-blue-600">
                        Cargas marítimas registradas
                    </span>

                    <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-lg font-bold text-blue-700">
                        {{ $loadsCount }}
                    </span>
                </div>
            </a>

            {{-- Clients --}}
            <a href="{{ route('filament.admin.resources.clients.index') }}"
                class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="rounded-xl bg-purple-50 p-3 dark:bg-purple-500/10">
                        <x-heroicon-o-users class="h-7 w-7 text-purple-600" />
                    </div>
                    <x-heroicon-o-arrow-up-right class="h-5 w-5 text-gray-400 transition group-hover:text-purple-600" />
                </div>
                <h3 class="mt-5 text-lg font-bold text-gray-900 dark:text-white">Clients</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Administración de clientes y comercializadoras.
                </p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-sm font-medium text-blue-600">
                        Clientes registrados
                    </span>

                    <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-lg font-bold text-blue-700">
                        {{ $clientsCount }}
                    </span>
                </div>
            </a>

            {{-- Farms --}}
            <a href="{{ route('filament.admin.resources.farms.index') }}"
                class="group rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-500/10">
                        <x-heroicon-o-sun class="h-7 w-7 text-amber-600" />
                    </div>
                    <x-heroicon-o-arrow-up-right class="h-5 w-5 text-gray-400 transition group-hover:text-amber-600" />
                </div>
                <h3 class="mt-5 text-lg font-bold text-gray-900 dark:text-white">Farms</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Gestión de fincas y variedades florales.
                </p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-sm font-medium text-blue-600">
                        Fincas registradas
                    </span>

                    <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-lg font-bold text-blue-700">
                        {{ $farmsCount }}
                    </span>
                </div>
            </a>

        </div>
    </x-filament::section>
</x-filament-widgets::widget>
