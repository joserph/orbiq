<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                    Filtrar actividad
                </h3>

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Consulta las operaciones según el período seleccionado.
                </p>
            </div>

            <div class="w-full sm:w-64">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="period">
                        <option value="this_month">Este mes</option>
                        <option value="last_3_months">Últimos 3 meses</option>
                        <option value="last_6_months">Últimos 6 meses</option>
                        <option value="this_year">Este año</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

        </div>
    </x-filament::section>
</x-filament-widgets::widget>