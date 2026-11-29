<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Load;
use App\Models\MasterInvoice;
use App\Models\MasterInvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterInvoiceService
{
    private array $boxTypes = ['fb', 'hb', 'qb', 'eb', 'db'];

    public function create(Load $load, array $data): MasterInvoice
    {
        return DB::transaction(function () use ($load, $data) {

            if ($load->masterInvoice()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Esta carga ya tiene una Master Invoice.',
                ]);
            }

            $company = Company::firstOrFail();

            $masterInvoice = MasterInvoice::create([
                'my_company_id' => $company->id,
                'load_id' => $load->id,
                'logistics_company_id' => $load->id_logistic_company,
                'bl' => $load->bl,
                'carrier' => $load->carrier,
                'invoice' => $data['invoice'],
                'date' => $data['date'],
                'user_id' => auth()->id(),
                'update_user' => auth()->id(),
            ]);

            $coordinations = $load->coordinations()->get();

            if ($coordinations->isEmpty()) {
                throw ValidationException::withMessages([
                    'invoice' => 'La carga no tiene coordinaciones.',
                ]);
            }

            /*
             * Expandir coordinaciones por variedad.
             * Cada coordinación puede contener varias variedades.
             */
            $items = collect();

            foreach ($coordinations as $coordination) {

                $varieties = $coordination->varieties ?? [];

                if (empty($varieties)) {
                    throw ValidationException::withMessages([
                        'invoice' => "La coordinación {$coordination->hawb} no tiene variedades.",
                    ]);
                }

                foreach ($varieties as $varietyId) {

                    $key = implode('-', [
                        $coordination->client_id,
                        $coordination->farm_id,
                        $varietyId,
                    ]);

                    if (! $items->has($key)) {
                        $items->put($key, [
                            'client_id' => $coordination->client_id,
                            'farm_id' => $coordination->farm_id,
                            'flower_variety_id' => $varietyId,
                            'hawb' => $coordination->hawb,
                            'hawb_received' => 0,
                            'fb' => 0,
                            'hb' => 0,
                            'qb' => 0,
                            'eb' => 0,
                            'db' => 0,
                        ]);
                    }

                    $item = $items->get($key);

                    /*
                     * Acumulamos las cantidades recibidas.
                     */
                    foreach ($this->boxTypes as $type) {
                        $item[$type] += (int) ($coordination->{$type . '_r'} ?? 0);
                    }

                    /*
                     * Seleccionar HAWB con mayor cantidad recibida.
                     */
                    $received = collect($this->boxTypes)->sum(
                        fn ($type) => (int) ($coordination->{$type . '_r'} ?? 0)
                    );

                    if ($received > $item['hawb_received']) {
                        $item['hawb'] = $coordination->hawb;
                        $item['hawb_received'] = $received;
                    }

                    $items->put($key, $item);
                }
            }

            /*
             * Crear Master Invoice Items.
             */
            foreach ($items as $item) {

                MasterInvoiceItem::create([
                    'master_invoice_id' => $masterInvoice->id,
                    'client_id' => $item['client_id'],
                    'farm_id' => $item['farm_id'],
                    'load_id' => $load->id,
                    'flower_variety_id' => $item['flower_variety_id'],
                    'hawb' => $item['hawb'],
                    'fb' => $item['fb'],
                    'hb' => $item['hb'],
                    'qb' => $item['qb'],
                    'eb' => $item['eb'],
                    'db' => $item['db'],
                    'user_id' => auth()->id(),
                    'update_user' => auth()->id(),
                ]);
            }

            return $masterInvoice;
        });
    }
}
