<x-filament-panels::page>
    @php
        // dd($record);
    @endphp
    @vite('resources/css/master-invoice.css')

    <div class="master-invoice">

        {{-- Información de la carga --}}
        <div class="mi-load-info">
            <div>
                <span>BL</span>
                <strong>{{ $record->bl }}</strong>
            </div>

            <div>
                <span>SHIPMENT</span>
                <strong>{{ $record->shipment }}</strong>
            </div>

            <div>
                <span>BOOKING</span>
                <strong>{{ $record->booking ?: '—' }}</strong>
            </div>

            {{-- <div>
                <span>CONTAINER</span>
                <strong>{{ $record->container_number ?: '—' }}</strong>
            </div> --}}
            <div>
                <span>INVOICE</span>
                <strong>
                    @if($masterInvoice)
                        {{ $masterInvoice->invoice ?: 'sin número' }}
                    @endif
                </strong>
            </div>
            <div>
                <span>DATE</span>
                <strong>
                    @if($masterInvoice)
                        {{ $masterInvoice->date?->format('d/m/Y') }}
                    @else
                        La cabecera todavía no ha sido registrada.
                    @endif
                </strong>
            </div>
        </div>
        
        {{-- // ALERT MESSAGE --}}

        @php
            $comparison = $this->getPiecesComparison();
        @endphp

        <div class="mi-pieces-alert
            {{ match ($comparison['status']) {
                'more' => 'mi-alert-warning',
                'less' => 'mi-alert-danger',
                'match' => 'mi-alert-success',
            } }}">

            @if($comparison['status'] === 'more')
                ⚠️ Master Invoice tiene
                <strong>{{ number_format($comparison['difference']) }}</strong>
                piezas MÁS que la coordinación.

            @elseif($comparison['status'] === 'less')
                ⚠️ Master Invoice tiene
                <strong>{{ number_format(abs($comparison['difference'])) }}</strong>
                piezas MENOS que la coordinación.

            @else
                ✓ Master Invoice coincide con la coordinación.
            @endif

            <div class="mi-pieces-alert-details">
                Master Invoice:
                <strong>{{ number_format($comparison['master']) }}</strong>
                &nbsp; | &nbsp;
                Coordinación:
                <strong>{{ number_format($comparison['coordination']) }}</strong>
            </div>
        </div>

        @if ($this->masterInvoice)
        {{-- Items --}}
        <section class="mi-card">
            <div class="mi-card-header mi-items-header">
                <h2>Items de Master Invoice</h2>

                {{-- <button
                    type="button"
                    class="mi-btn mi-btn-primary"
                    wire:click="mountAction('createItem')"
                    @disabled(!$masterInvoice)
                >
                    + Nuevo ítem
                </button> --}}
                {{ ($this->createItemAction) }}
            </div>

            <div class="mi-table-wrapper">
                <table class="mi-table">
                    <thead>
                        <tr>
                            <th>CLIENTE</th>
                            <th>FINCA</th>
                            <th>HAWB</th>
                            <th>VARIEDAD</th>
                            <th>PIECES</th>
                            @if ($record->fb_status)<th>FB</th> @endif
                            @if ($record->hb_status)<th>HB</th> @endif
                            @if ($record->qb_status)<th>QB</th> @endif
                            @if ($record->eb_status)<th>EB</th> @endif
                            @if ($record->db_status)<th>DB</th> @endif
                            <th>FULLS</th>
                            <th>STEMS</th>
                            <th>BUNCHES</th>
                            <th>PRICE</th>
                            <th>TOTAL</th>
                            <th>ACCIONES</th>
                        </tr>
                    </thead>

                    <tbody>
                        {{-- @foreach($masterInvoice?->items ?? [] as $item) --}}
                        @foreach(
                            $masterInvoice->items->sortBy(
                                fn ($item) => mb_strtolower($item->farm?->name ?? '')
                            ) as $item
                        )
                            <tr>
                                <td>{{ $item->client?->name }}</td>
                                <td>{{ $item->farm?->name }}</td>
                                <td>{{ $item->hawb }}</td>
                                <td>{{ $item->flowerVariety?->name }}</td>
                                <td>{{ $item->pieces }}</td>
                                @if ($record->fb_status) <td>{{ $item->fb }}</td> @endif
                                @if ($record->hb_status) <td>{{ $item->hb }}</td> @endif
                                @if ($record->qb_status) <td>{{ $item->qb }}</td> @endif
                                @if ($record->eb_status) <td>{{ $item->eb }}</td> @endif
                                @if ($record->db_status) <td>{{ $item->db }}</td> @endif
                                {{-- <td>{{ $item->fb }}</td>
                                <td>{{ $item->hb }}</td>
                                <td>{{ $item->qb }}</td>
                                <td>{{ $item->eb }}</td>
                                <td>{{ $item->db }}</td> --}}
                                <td>{{ number_format($item->fulls, 3) }}</td>
                                <td>{{ $item->stems }}</td>
                                <td>{{ $item->bunches }}</td>
                                <td>{{ number_format($item->price, 4) }}</td>
                                <td>{{ number_format($item->total, 2) }}</td>
                                <td>
                                    {{-- <button
                                        type="button"
                                        wire:click="mountAction('editItem', { itemId: {{ $item->id }} })"
                                        class="text-gray-500 hover:text-primary-600"
                                        title="Editar ítem"
                                    >
                                        <x-filament::icon
                                            icon="heroicon-o-pencil-square"
                                            class="w-5 h-5"
                                        />
                                    </button> --}}
                                    {{ ($this->editItemAction)(['itemId' => $item->id]) }}
                                    {{ ($this->deleteItemAction)(['itemId' => $item->id]) }}
                                    
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr>
                            <td colspan="4">TOTAL MASTER INVOICE</td>
                            <td>{{ $masterInvoice?->items->sum('pieces') ?? 0 }}</td>
                            @if ($record->fb_status) <td>{{ $masterInvoice?->items->sum('fb') ?? 0 }}</td> @endif
                            @if ($record->hb_status) <td>{{ $masterInvoice?->items->sum('hb') ?? 0 }}</td> @endif
                            @if ($record->qb_status) <td>{{ $masterInvoice?->items->sum('qb') ?? 0 }}</td> @endif
                            @if ($record->eb_status) <td>{{ $masterInvoice?->items->sum('eb') ?? 0 }}</td> @endif
                            @if ($record->db_status) <td>{{ $masterInvoice?->items->sum('db') ?? 0 }}</td> @endif
                            {{-- <td>{{ $masterInvoice?->items->sum('fb') ?? 0 }}</td>
                            <td>{{ $masterInvoice?->items->sum('hb') ?? 0 }}</td>
                            <td>{{ $masterInvoice?->items->sum('qb') ?? 0 }}</td>
                            <td>{{ $masterInvoice?->items->sum('eb') ?? 0 }}</td>
                            <td>{{ $masterInvoice?->items->sum('db') ?? 0 }}</td> --}}
                            <td>{{ number_format($masterInvoice?->items->sum('fulls') ?? 0, 3) }}</td>
                            <td>{{ $masterInvoice?->items->sum('stems') }}</td>
                            <td>{{ $masterInvoice?->items->sum('bunches') }}</td>
                            <td></td>
                            <td>{{ number_format($masterInvoice?->items->sum('total') ?? 0, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        @endif
        
        <x-filament-actions::modals
            id="edit-master-invoice-item"
            width="5xl">
            <x-slot name="trigger">
                <span></span>
            </x-slot>

            <x-slot name="heading">
                Editar ítem Master Invoice
            </x-slot>

            <div class="grid grid-cols-3 gap-5">

                @foreach([
                    'fb' => 'FB',
                    'hb' => 'HB',
                    'qb' => 'QB',
                    'eb' => 'EB',
                    'db' => 'DB',
                    'stems' => 'Stems',
                    'price' => 'Precio',
                    'hawb' => 'HAWB',
                ] as $field => $label)

                    <div>
                        <label class="fi-fo-field-wrp-label">
                            {{ $label }}
                        </label>

                        <input
                            type="number"
                            wire:model.live="itemForm.{{ $field }}"
                            class="fi-input-wrp fi-input"
                        >
                    </div>

                @endforeach

                <div>
                    <label class="fi-fo-field-wrp-label">
                        Stems por bunch
                    </label>

                    <select
                        wire:model.live="itemForm.stems_p_bunches"
                        class="fi-input-wrp fi-input"
                    >
                        @foreach([1,5,6,7,8,9,10,12,25] as $value)
                            <option value="{{ $value }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="grid grid-cols-4 gap-4 mt-6 rounded-xl bg-gray-50 p-5 dark:bg-gray-900">

                <div>
                    <span class="text-sm text-gray-500">Pieces</span>
                    <strong class="block text-xl">-</strong>
                </div>

                <div>
                    <span class="text-sm text-gray-500">Fulls</span>
                    <strong class="block text-xl">-</strong>
                </div>

                <div>
                    <span class="text-sm text-gray-500">Bunches</span>
                    <strong class="block text-xl">-</strong>
                </div>

                <div>
                    <span class="text-sm text-gray-500">Total</span>
                    <strong class="block text-xl text-success-600">
                        -
                    </strong>
                </div>

            </div>

            <x-slot name="footer">
                <div class="flex justify-end gap-3">

                    <x-filament::button
                        color="gray"
                        wire:click="closeItemModal"
                    >
                        Cancelar
                    </x-filament::button>

                    <x-filament::button
                        color="primary"
                        wire:click="saveItem"
                    >
                        Guardar cambios
                    </x-filament::button>

                </div>
            </x-slot>

        </x-filament::modal>

    </div>
</x-filament-panels::page>

