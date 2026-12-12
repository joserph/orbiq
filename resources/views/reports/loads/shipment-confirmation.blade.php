<!DOCTYPE html>
<html lang="en">
<head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <meta http-equiv="X-UA-Compatible" content="ie=edge">
      <title>SHIPMENT CONFIRMATION {{ $load->bl }}</title>
      <style>
         @page {
            margin: 0cm 0cm;
            font-size: 1em;
         }
         body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 3cm 1cm 1cm;
         }
         .text-center{
            text-align: center;
         }
         .text-right{
            text-align: right;
         }
         .text-left{
            text-align: left;
         }
         table {
            border-collapse: collapse;
            width: 100%;
            page-break-before: auto;
         }
         .small-letter{
            font-size: 9px;
            font-weight: normal;
         }
         .medium-letter{
            font-size: 10px;
         }
         .large-letter{
            font-size: 13px;
         }
         .farms{
            width: 300px;
         }
         table, th{
            border: 1px solid black;
            height: 14px;
         }
         table, td{
            border: 1px solid black;
            height: 12px;
         }
         .text-white{
            color: #fff;
         }
         .sin-border{
            border-top: 1px solid black;
            border-right: 1px solid white;
            border-bottom: 1px solid black;
            border-left: 1px solid white;
            height: 3px;
         }
         .box-size{
            width: 40px;
         }
         .hawb{
            width: 75px;
         }
         .pcs-bxs{
            width: 40px;
         }
         .gris{
            background-color: #d1cfcf;
         }
         header {
            position: fixed;
            top: 1cm;
            left: 1cm;
            right: 1cm;
            height: 2cm;
            text-align: center;
            line-height: 3px;
         }

         footer {
            position: fixed;
            bottom: 0cm;
            left: 0cm;
            right: 0cm;
            height: 2cm;
            background-color: #F93855;
            color: white;
            text-align: center;
            line-height: 35px;
         }
         .headTitulo{
            padding: 5px 0 -7px 0;
         }
         .headDetalle{
            padding: 2px 0 0 3px;
         }
    </style>
</head>
<body>
   <header>
      <table>
         <tr>
            <th colspan="4" class="large-letter headTitulo">SHIPMENT CONFIRMATION</th>
         </tr>
         <tr>
            <th class="medium-letter text-left pcs-bxs headDetalle">Date:</th>
            <th class="small-letter text-left farms headDetalle">{{ date('l, d F - Y', strtotime($load->date)) }}</th>
            <th class="medium-letter text-left pcs-bxs headDetalle">Pcs:</th>
            <th class="small-letter text-left headDetalle">{{ number_format($masterInvoice->total_pieces, 0, '.','') }}</th>
         </tr>
         <tr>
            <th class="medium-letter text-left headDetalle">Client:</th>
            <th class="small-letter text-left headDetalle">{{ $company->legal_name }}</th>
            <th class="medium-letter text-left headDetalle">Carrier:</th>
            <th class="small-letter text-left headDetalle">MARITIMO</th>
         </tr>
         <tr>
               <th class="medium-letter text-left headDetalle">BL:</th>
               <th colspan="3" class="small-letter text-left headDetalle">{{ $load->bl }}</th>
         </tr>
      </table>
   </header>
   <main>
      <table class="table">
         @php
               $totalFulls = 0; $totalHb = 0; $totalQb = 0; $totalEb = 0; $totalPieces = 0; $totalFb = 0; $totalDb = 0;
        @endphp
        @foreach ($items as $clientId => $clientItems)
            @php
                $client = $clientItems->first()->client;
            @endphp
            <tr>
               <th colspan="8" class="sin-border"></th>
            </tr>
            <tr>
               <th class="text-center medium-letter" colspan="8">{{ $client->name }}</th>
            </tr>
            <tr class="gris">
                <th class="text-center medium-letter">EXPORTER</th>
                <th class="text-center medium-letter hawb">VARIETY</th>
                <th class="text-center medium-letter hawb">HAWB</th>
                <th class="text-center medium-letter pcs-bxs">PCS</th>
                <th class="text-center medium-letter pcs-bxs">BXS</th>
                @if ($load->fb_status)<th class="text-center medium-letter box-size">FB</th> @endif
                @if ($load->hb_status)<th class="text-center medium-letter box-size">HB</th> @endif
                @if ($load->qb_status)<th class="text-center medium-letter box-size">QB</th> @endif
                @if ($load->eb_status)<th class="text-center medium-letter box-size">EB</th> @endif
                @if ($load->db_status)<th class="text-center medium-letter box-size">DB</th> @endif
            </tr>
            <tbody>
                @foreach ($clientItems as $item)
                    @php
                        $totalFulls+= $item->fulls;
                        $totalFb += $item->fb;
                        $totalHb += $item->hb;
                        $totalQb += $item->qb;
                        $totalEb += $item->eb;
                        $totalDb += $item->db;
                        $totalPieces += $item->pieces;
                    @endphp
                
                    <tr>
                        <td class="small-letter farms">{{ $item->farm->name }}</td>
                        <td class="small-letter text-center">{{ $item->flowerVariety->name }}</td>
                        <td class="small-letter text-center">{{ $item->hawb }}</td>
                        <td class="small-letter text-center">{{ $item->pieces }}</td>
                        <td class="small-letter text-center">{{ number_format($item->fulls, 3, '.','') }}</td>
                        @if ($load->fb_status) <td class="small-letter text-center">{{ $item->fb }}</td> @endif
                        @if ($load->hb_status) <td class="small-letter text-center">{{ $item->hb }}</td> @endif
                        @if ($load->qb_status) <td class="small-letter text-center">{{ $item->qb }}</td> @endif
                        @if ($load->eb_status) <td class="small-letter text-center">{{ $item->eb }}</td> @endif
                        @if ($load->db_status) <td class="small-letter text-center">{{ $item->db }}</td> @endif
                    </tr>
               @endforeach
            </tbody>
            
            <tfoot>
               <tr class="gris">
                    <th class="small-letter text-right" colspan="3">Total:</th>
                    <th class="small-letter">{{ $clientItems->sum('pieces') }}</th>
                    <th class="small-letter">{{ number_format($clientItems->sum('fulls'), 3, '.','') }}</th>
                    @if ($load->fb_status) <td class="small-letter text-center">{{ $clientItems->sum('fb') }}</td> @endif
                    @if ($load->hb_status) <td class="small-letter text-center">{{ $clientItems->sum('hb') }}</td> @endif
                    @if ($load->qb_status) <td class="small-letter text-center">{{ $clientItems->sum('qb') }}</td> @endif
                    @if ($load->eb_status) <td class="small-letter text-center">{{ $clientItems->sum('eb') }}</td> @endif
                    @if ($load->db_status) <td class="small-letter text-center">{{ $clientItems->sum('db') }}</td> @endif
               </tr>
         @endforeach
               <tr>
                  <th colspan="8" class="sin-border"></th>
               </tr>
               <tr class="gris">
                    <th colspan="3">Total Global:</th>
                    <th class="small-letter">{{ $totalPieces }}</th>
                    <th class="small-letter">{{ number_format($totalFulls, 3, '.','') }}</th>
                    @if ($load->fb_status) <th class="small-letter text-center">{{ $totalFb->sum('fb') }}</th> @endif
                    @if ($load->hb_status) <th class="small-letter text-center">{{ $totalHb }}</th> @endif
                    @if ($load->qb_status) <th class="small-letter text-center">{{ $totalQb }}</th> @endif
                    @if ($load->eb_status) <th class="small-letter text-center">{{ $totalEb }}</th> @endif
                    @if ($load->db_status) <th class="small-letter text-center">{{ $totalDb }}</th> @endif
               </tr>
            </tfoot>
      </table>
   </main>
</body>
</html>