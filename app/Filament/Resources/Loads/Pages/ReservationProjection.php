<?php

namespace App\Filament\Resources\Loads\Pages;

use App\Filament\Resources\Loads\LoadResource;
use App\Models\LoadReservation;
use Filament\Resources\Pages\Page;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;

class ReservationProjection extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LoadResource::class;

    protected string $view =
        'filament.resources.loads.pages.reservation-projection';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return 'Proyección de reservas';
    }

    public function getReservationDetails(): array
    {
        return LoadReservation::query()
            ->with('client')
            ->where('load_id', $this->record->id)
            ->orderBy('client_id')
            ->get()
            ->map(function (LoadReservation $reservation): array {

                $coordinated = (int) $this->record
                    ->coordinations()
                    ->where('client_id', $reservation->client_id)
                    ->sum('pieces');

                $reserved = (int) $reservation->reserved_pieces;

                return [
                    'client' => $reservation->client?->name ?? 'Cliente eliminado',
                    'reserved' => $reserved,
                    'coordinated' => $coordinated,
                    'pending' => max(0, $reserved - $coordinated),
                    'excess' => max(0, $coordinated - $reserved),
                    'percentage' => $reserved > 0
                        ? round(($coordinated / $reserved) * 100, 2)
                        : 0,
                ];
            })
            ->all();
    }

    public function getReservationSummary(): array
    {
        $details = collect($this->getReservationDetails());

        $reserved = $details->sum('reserved');
        $coordinated = $details->sum('coordinated');

        return [
            'reserved' => $reserved,
            'coordinated' => $coordinated,
            'pending' => max(0, $reserved - $coordinated),
            'excess' => max(0, $coordinated - $reserved),
            'percentage' => $reserved > 0
                ? round(($coordinated / $reserved) * 100, 2)
                : 0,
        ];
    }
}
