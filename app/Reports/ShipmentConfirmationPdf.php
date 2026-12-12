<?php

namespace App\Reports;

use App\Models\Company;
use App\Models\MasterInvoiceItem;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Load;
use App\Models\LogisticsCompany;

class ShipmentConfirmationPdf
{
    public function download(Load $record)
    {
        $load = $record;
        $company = Company::with('country', 'city', 'state')->first();
        $logistic_company = LogisticsCompany::with('city', 'country', 'state')->where('id', $load->id_logistic_company)->first();
        
        $masterInvoice = $load
            ->masterInvoice()
            ->firstOrFail();

        $items = MasterInvoiceItem::query()
            ->where('master_invoice_id', $masterInvoice->id)
            ->with(['client', 'farm', 'flowerVariety'])
            ->join('farms', 'farms.id', '=', 'master_invoice_items.farm_id')
            ->join('clients', 'clients.id', '=', 'master_invoice_items.client_id')
            ->orderBy('clients.name', 'ASC')
            ->orderBy('farms.name', 'ASC')
            ->select('master_invoice_items.*')
            ->get()
            ->groupBy('client_id');
        // dd($items);
        $pdf = Pdf::loadView(
            'reports.loads.shipment-confirmation',
            [
                'load' => $load,
                'masterInvoice' => $masterInvoice,
                'items' => $items,
                'company' => $company,
                'logistic_company' => $logistic_company,
            ]
        )->setPaper('a4', 'portrait');
        // dd($company);
        return $pdf->stream(
            'shipment-confirmation-' . $load->id . '.pdf'
        );
    }
}
