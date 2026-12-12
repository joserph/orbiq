@php
    use Carbon\Carbon;

    $record = $getRecord();

    $departure = $record->date
        ? Carbon::parse($record->date)->startOfDay()
        : null;

    $arrival = $record->arrival_date
        ? Carbon::parse($record->arrival_date)->startOfDay()
        : null;

    $today = Carbon::today();

    // Verificar el estatus real del contenedor
    // $status = mb_strtolower(trim((string) ($record->status ?? '')));

    // $isArrived = $status === 'llegado';
    $status = $record->status;

    $isArrived = in_array($status, ['arrived', 'completed'], true);
    $isCompleted = $status === 'completed';
    $isCancelled = $status === 'cancelled';

    // Valores iniciales
    $label = 'Fechas pendientes';
    $detail = 'Sin fechas disponibles';
    $percentage = 0;
    $color = '#9CA3AF';

    // Si el contenedor ya llegó, prevalece el estatus
    // if ($isArrived) {

    //     $percentage = 100;
    //     $label = 'Contenedor llegado';
    //     $detail = 'Entrega completada';
    //     $color = '#22C55E';

    // } elseif ($departure && $arrival && $arrival->gte($departure)) {
    if ($isCancelled) {

        $percentage = 0;
        $label = 'Viaje cancelado';
        $detail = 'Seguimiento cancelado';
        $color = '#9CA3AF';

    } elseif ($isArrived) {

        $percentage = 100;
        $label = $isCompleted
            ? 'Proceso completado'
            : 'Contenedor llegado';

        $detail = $isCompleted
            ? 'Proceso finalizado'
            : 'Entrega completada';

        $color = '#22C55E';

    } elseif ($departure && $arrival && $arrival->gte($departure)) {

        $totalDays = max(1, $departure->diffInDays($arrival));

        if ($today->lt($departure)) {

            $daysToDeparture = (int) $today->diffInDays($departure, false);
            $daysToArrival = (int) $today->diffInDays($arrival, false);

            $label = 'Próximo a salir';

            $detail = $daysToDeparture === 0
                ? "Sale hoy · Llegada en {$daysToArrival} días"
                : "Sale en {$daysToDeparture} días";

            $color = '#9CA3AF';

        } elseif ($today->lt($arrival)) {

            $elapsed = $departure->diffInDays($today);

            $percentage = min(
                99,
                (int) floor(($elapsed / $totalDays) * 100)
            );

            $daysLeft = (int) $today->diffInDays($arrival, false);

            $label = 'En tránsito';
            $detail = "{$daysLeft} días restantes";
            $color = '#3B82F6';

        } elseif ($today->equalTo($arrival)) {

            $percentage = 100;
            $label = 'Llegada prevista hoy';
            $detail = '0 días restantes';
            $color = '#22C55E';

        } else {

            $percentage = 100;

            $lateDays = (int) $arrival->diffInDays($today);

            $label = 'Fecha prevista vencida';
            $detail = "{$lateDays} días de retraso";
            $color = '#F59E0B';
        }
    }
@endphp

<div class="w-44 space-y-1.5 py-1">

    <div class="text-sm font-medium text-gray-800 dark:text-gray-100">
        {{ $label }}
    </div>

    {{-- Barra de progreso --}}
    <div style="width: 180px; height: 12px; background: #E5E7EB; border-radius: 6px; overflow: hidden;">
        <div
            style="
                width: {{ $percentage }}%;
                height: 12px;
                background-color: {{ $color }};
                border-radius: 6px;
                transition: width 0.3s ease;
            "
        ></div>
    </div>

    <div class="text-xs text-gray-600 dark:text-gray-300">
        {{ $detail }}
    </div>

</div>
