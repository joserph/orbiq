<?php

namespace App\Filament\Resources\Loads\Pages;

use App\Filament\Resources\Loads\Actions\CreatePalletDetailAction;
use App\Filament\Resources\Loads\Actions\DeletePalletAction;
use App\Filament\Resources\Loads\Actions\DeletePalletDetailAction;
use App\Filament\Resources\Loads\Actions\EditPalletDetailAction;
use App\Filament\Resources\Loads\LoadResource;
use App\Models\Load;
use App\Models\LoadCoordination;
use App\Models\Pallet;
use App\Models\PalletDetail;
use App\Services\CustomerLoadReport;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

class LoadPallets extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LoadResource::class;

    protected string $view = 'filament.resources.loads.pages.load-pallets';
    public array $selectedPalletDetails = [];
    public bool $newPalletUsda = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return 'Paletas marítimas';
    }

    protected function getHeaderActions(): array
    {
        return [
            // Action::make('createPallet')
            //     ->label('Nueva Paleta')
            //     ->icon('heroicon-o-plus')
            //     ->color('success')
            //     ->visible(fn (): bool =>
            //         $this->getPalletizedBoxes() < $this->getCoordinatedBoxes()
            //     )
            //     ->action(function (): void {

            //         DB::transaction(function (): void {

            //             $load = Load::query()
            //                 ->lockForUpdate()
            //                 ->findOrFail($this->record->id);

            //             $lastCounter = Pallet::query()
            //                 ->where('load_id', $load->id)
            //                 ->get()
            //                 ->max(fn ($pallet) => (int) $pallet->counter) ?? 0;

            //             $counter = $lastCounter + 1;

            //             $usda = $this->newPalletUsda;

            //             $number = $usda
            //                 ? $load->shipment . '-USDA-' . $counter
            //                 : $load->shipment . '-' . $counter;

            //             Pallet::create([
            //                 'counter' => (string) $counter,
            //                 'number' => $number,
            //                 'quantity' => 0,
            //                 'usda' => $usda,
            //                 'load_id' => $load->id,
            //             ]);

            //         });

            //         Notification::make()
            //             ->success()
            //             ->title('Paleta creada correctamente')
            //             ->send();

            //         $this->redirect(
            //             LoadResource::getUrl('pallets', [
            //                 'record' => $this->record,
            //             ])
            //         );
            //     }),
            ActionGroup::make([
                Action::make('exportCustomerReport')
                ->label('Informes')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn (): bool =>
                    $this->getCoordinatedBoxes() > 0
                    && $this->getPalletizedBoxes() === $this->getCoordinatedBoxes()
                )
                ->action(function (): mixed {
                    return app(CustomerLoadReport::class)
                        ->download($this->record);
                }),

            Action::make('exportLoadPlan')
                ->label('Plano de carga')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action('exportLoadPlan')
                ->visible(fn (): bool =>
                    $this->getCoordinatedBoxes() > 0
                    && $this->getPalletizedBoxes() === $this->getCoordinatedBoxes()
                ),
            ])
                ->label('Reportes EXCEL')
                ->icon('heroicon-o-document-chart-bar')
                ->color('success')
                ->button(),
            

        ];
    }

    public function createPallet(): void
    {
        if ($this->getPalletizedBoxes() >= $this->getCoordinatedBoxes()) {
            Notification::make()
                ->warning()
                ->title('No puedes crear otra paleta')
                ->body('Todas las cajas coordinadas ya están paletizadas.')
                ->send();

            return;
        }

        $usda = $this->newPalletUsda;

        $result = DB::transaction(function () use ($usda): array {

            $load = Load::query()
                ->lockForUpdate()
                ->findOrFail($this->record->id);

            // Generar el siguiente número correlativo.
            $lastCounter = Pallet::query()
                ->where('load_id', $load->id)
                ->get()
                ->max(fn ($pallet) => (int) $pallet->counter) ?? 0;

            $counter = $lastCounter + 1;

            $number = $usda
                ? $load->shipment . '-USDA-' . $counter
                : $load->shipment . '-' . $counter;

            // Crear la paleta.
            $pallet = Pallet::create([
                'counter' => (string) $counter,
                'number' => $number,
                'quantity' => 0,
                'usda' => $usda,
                'load_id' => $load->id,
            ]);

            // Si es una paleta normal, solamente crearla.
            if (! $usda) {
                return [
                    'created' => 0,
                    'number' => $number,
                ];
            }

            // Obtener todas las coordinaciones de esta carga.
            $coordinations = LoadCoordination::query()
                ->where('load_id', $load->id)
                ->orderBy('farm_id')
                ->orderBy('client_id')
                ->orderBy('id')
                ->get()
                ->groupBy(fn ($coordination) =>
                    $coordination->farm_id . '-' . $coordination->client_id
                );

            // Obtener todas las cajas que ya están embarcadas,
            // agrupadas por finca y cliente, en todas las paletas.
            $allocated = PalletDetail::query()
                ->whereHas('pallet', function ($query) use ($load) {
                    $query->where('load_id', $load->id);
                })
                ->selectRaw('
                    farm_id,
                    client_id,
                    COALESCE(SUM(fb), 0) as fb,
                    COALESCE(SUM(hb), 0) as hb,
                    COALESCE(SUM(qb), 0) as qb,
                    COALESCE(SUM(eb), 0) as eb,
                    COALESCE(SUM(db), 0) as db
                ')
                ->groupBy('farm_id', 'client_id')
                ->get()
                ->keyBy(fn ($detail) =>
                    $detail->farm_id . '-' . $detail->client_id
                );

            $activeBoxes = collect(['fb', 'hb', 'qb', 'eb', 'db'])
                ->filter(fn ($box) => $load->{$box . '_status'});

            $createdCount = 0;

            // Revisar cada combinación de finca y cliente.
            foreach ($coordinations as $key => $items) {

                $firstCoordination = $items->first();

                $alreadyAllocated = $allocated->get($key);

                // Buscar el primer tipo de caja que todavía tenga pendiente.
                $pendingBox = null;

                foreach ($activeBoxes as $box) {

                    $received = $items->sum(
                        fn ($coordination) =>
                            (int) $coordination->{$box . '_r'}
                    );

                    $shipped = (int) ($alreadyAllocated->{$box} ?? 0);

                    $pending = $received - $shipped;

                    if ($pending > 0) {
                        $pendingBox = $box;
                        break;
                    }
                }

                // Si no tiene cajas pendientes, no agregar esta finca.
                if (! $pendingBox) {
                    continue;
                }

                // Crear una sola fila con una pieza del tipo pendiente.
                PalletDetail::create([
                    'pallet_id' => $pallet->id,
                    'load_coordination_id' => $firstCoordination->id,
                    'farm_id' => $firstCoordination->farm_id,
                    'client_id' => $firstCoordination->client_id,

                    'fb' => $pendingBox === 'fb' ? 1 : 0,
                    'hb' => $pendingBox === 'hb' ? 1 : 0,
                    'qb' => $pendingBox === 'qb' ? 1 : 0,
                    'eb' => $pendingBox === 'eb' ? 1 : 0,
                    'db' => $pendingBox === 'db' ? 1 : 0,

                    'piso' => false,
                ]);

                $createdCount++;
            }

            // No conservar una paleta USDA vacía.
            if ($usda && $createdCount === 0) {
                $pallet->delete();
            }

            return [
                'created' => $createdCount,
                'number' => $number,
            ];
        });

        $this->newPalletUsda = false;

        if ($usda && $result['created'] === 0) {
            Notification::make()
                ->warning()
                ->title('No hay fincas pendientes')
                ->body('Todas las fincas y clientes ya tienen sus cajas completas. No se creó ninguna paleta USDA.')
                ->persistent()
                ->send();

            $this->dispatch('$refresh');

            return;
        }

        Notification::make()
            ->success()
            ->title('Paleta creada correctamente')
            ->body(
                $usda
                    ? "Paleta {$result['number']} creada con {$result['created']} fincas."
                    : "Paleta {$result['number']} creada."
            )
            ->send();

        $this->redirect(
            LoadResource::getUrl('pallets', [
                'record' => $this->record,
            ])
        );
    }


    // public function createPallet(): void
    // {
    //     if ($this->getPalletizedBoxes() >= $this->getCoordinatedBoxes()) {
    //         Notification::make()
    //             ->warning()
    //             ->title('No puedes crear otra paleta')
    //             ->body('Todas las cajas coordinadas ya están paletizadas.')
    //             ->send();

    //         return;
    //     }

    //     DB::transaction(function (): void {

    //         $load = Load::query()
    //             ->lockForUpdate()
    //             ->findOrFail($this->record->id);

    //         $lastCounter = Pallet::query()
    //             ->where('load_id', $load->id)
    //             ->get()
    //             ->max(fn ($pallet) => (int) $pallet->counter) ?? 0;

    //         $counter = $lastCounter + 1;

    //         $usda = $this->newPalletUsda;

    //         $number = $usda
    //             ? $load->shipment . '-USDA-' . $counter
    //             : $load->shipment . '-' . $counter;

    //         Pallet::create([
    //             'counter' => (string) $counter,
    //             'number' => $number,
    //             'quantity' => 0,
    //             'usda' => $usda,
    //             'load_id' => $load->id,
    //         ]);

    //     });

    //     $this->newPalletUsda = false;

    //     Notification::make()
    //         ->success()
    //         ->title('Paleta creada correctamente')
    //         ->send();

    //     $this->redirect(
    //         LoadResource::getUrl('pallets', [
    //             'record' => $this->record,
    //         ])
    //     );
    // }

    public function getPallets()
    {
        return Pallet::query()
            ->where('load_id', $this->record->id)
            // ->orderByRaw('CAST(counter AS UNSIGNED)')
            ->orderByDesc('id')
            ->get();
    }

    public function getCoordinationOptions(): array
    {
        return LoadCoordination::query()
            ->with(['farm', 'client'])
            ->where('load_id', $this->record->id)
            ->orderBy('hawb')
            ->get()
            ->mapWithKeys(function ($coordination) {
                $label = $coordination->hawb
                    . ' | '
                    . ($coordination->farm?->name ?? 'Sin finca')
                    . ' | '
                    . ($coordination->client?->name ?? 'Sin cliente');

                return [$coordination->id => $label];
            })
            ->toArray();
    }

    public function getAvailableBoxes(int $coordinationId): array
    {
        $coordination = LoadCoordination::query()
            ->where('load_id', $this->record->id)
            ->findOrFail($coordinationId);

        $allocated = PalletDetail::query()
            ->where('load_coordination_id', $coordinationId)
            ->selectRaw('
                COALESCE(SUM(fb), 0) as fb,
                COALESCE(SUM(hb), 0) as hb,
                COALESCE(SUM(qb), 0) as qb,
                COALESCE(SUM(eb), 0) as eb,
                COALESCE(SUM(db), 0) as db
            ')
            ->first();

        return [
            'fb' => max(0, (int) $coordination->fb_r - (int) $allocated->fb),
            'hb' => max(0, (int) $coordination->hb_r - (int) $allocated->hb),
            'qb' => max(0, (int) $coordination->qb_r - (int) $allocated->qb),
            'eb' => max(0, (int) $coordination->eb_r - (int) $allocated->eb),
            'db' => max(0, (int) $coordination->db_r - (int) $allocated->db),
        ];
    }

    public function createPalletDetailAction(): Action
    {
        return CreatePalletDetailAction::make($this);
    }

    public function DeletePalletDetailAction(): Action
    {
        return DeletePalletDetailAction::make($this);
    }

    public function getPalletDetails(Pallet $pallet)
    {
        // return PalletDetail::query()
        //     ->with(['farm', 'client', 'loadCoordination'])
        //     ->where('pallet_id', $pallet->id)
        //     ->get();
        return PalletDetail::query()
            ->with(['farm', 'client', 'loadCoordination'])
            ->join('clients', 'clients.id', '=', 'pallet_details.client_id')
            ->join('farms', 'farms.id', '=', 'pallet_details.farm_id')
            ->where('pallet_details.pallet_id', $pallet->id)
            ->orderBy('clients.name', 'asc')
            ->orderBy('farms.name', 'asc')
            ->select('pallet_details.*')
            ->get();
    }

    public function editPalletDetailAction(): Action
    {
        return EditPalletDetailAction::make($this);
    }

    public function deletePallet(int $palletId): void
    {
        DB::transaction(function () use ($palletId) {

            $pallet = Pallet::where('load_id', $this->record->id)
                ->lockForUpdate()
                ->findOrFail($palletId);

            // Solo permitir eliminar la última paleta
            $lastPalletId = Pallet::where('load_id', $this->record->id)
                ->max('id');

            if ($pallet->id != $lastPalletId) {
                Notification::make()
                    ->danger()
                    ->title('No se puede eliminar')
                    ->body('Solo puedes eliminar la última paleta agregada.')
                    ->persistent()
                    ->send();

                return;
            }

            // Eliminar los detalles y sus coordinaciones asignadas
            PalletDetail::where('pallet_id', $pallet->id)->delete();

            // Eliminar la paleta
            $pallet->delete();
        });

        $this->dispatch('$refresh');
    }

    public function deletePalletAction(): Action
    {
        return DeletePalletAction::make($this);
    }

    public function getPalletizedBoxes(): int
    {
        return (int) PalletDetail::query()
            ->whereHas('pallet', function ($query) {
                $query->where('load_id', $this->record->id);
            })
            ->sum('quantity');
    }

    public function getCoordinatedBoxes(): int
    {
        return (int) LoadCoordination::query()
            ->where('load_id', $this->record->id)
            ->sum('pieces_r');
    }

    public function getPalletizationPercentage(): float
    {
        $coordinated = $this->getCoordinatedBoxes();

        if ($coordinated <= 0) {
            return 0;
        }

        return min(
            100,
            ($this->getPalletizedBoxes() / $coordinated) * 100
        );
    }

    public function deletePalletDetail(int $detailId): void
    {
        $detail = PalletDetail::query()
            ->whereHas('pallet', function ($query) {
                $query->where('load_id', $this->record->id);
            })
            ->findOrFail($detailId);

        $detail->delete();

        \Filament\Notifications\Notification::make()
            ->success()
            ->title('Coordinación eliminada')
            ->send();
    }

    public function deleteSelectedPalletDetails(int $palletId): void
    {
        // Obtener los detalles seleccionados de esta paleta.
        $selected = $this->selectedPalletDetails[$palletId] ?? [];

        // Los checkbox ahora guardan true/false por cada ID.
        $selectedIds = array_keys(array_filter(
            is_array($selected) ? $selected : []
        ));

        $selectedIds = array_map('intval', $selectedIds);

        if (empty($selectedIds)) {
            Notification::make()
                ->warning()
                ->title('No hay fincas seleccionadas')
                ->send();

            return;
        }

        $deletedCount = 0;

        DB::transaction(function () use ($palletId, $selectedIds, &$deletedCount) {

            $pallet = Pallet::query()
                ->where('load_id', $this->record->id)
                ->lockForUpdate()
                ->findOrFail($palletId);

            $details = PalletDetail::query()
                ->where('pallet_id', $pallet->id)
                ->whereIn('id', $selectedIds)
                ->get();

            foreach ($details as $detail) {
                $detail->delete();
                $deletedCount++;
            }

            $pallet->refreshQuantity();
        });

        unset($this->selectedPalletDetails[$palletId]);

        Notification::make()
            ->success()
            ->title('Fincas eliminadas')
            ->body("Se eliminaron {$deletedCount} registros.")
            ->send();

        $this->dispatch('$refresh');
    }

    public function deleteSelectedPalletDetailsAction(): Action
    {
        return Action::make('deleteSelectedPalletDetails')
            ->label('Eliminar finca')
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->requiresConfirmation()
            ->modalHeading('Eliminar fincas de la paleta')
            ->modalDescription('¿Estás seguro de que deseas eliminar las fincas seleccionadas? Esta acción no eliminará las coordinaciones originales.')
            ->modalSubmitActionLabel('Sí, eliminar')
            ->action(function (array $arguments): void {
                $this->deleteSelectedPalletDetails(
                    (int) $arguments['palletId']
                );
            });
    }

    public function exportLoadPlan(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(\App\Services\LoadPlanReport::class)
            ->download($this->record);
    }

}
