<?php

namespace App\Http\Controllers;

use App\Models\Rma;

use Illuminate\Http\Request;

class ReturnMerchandiseAuthorizationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('returns.create-rma');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'order' => 'required',
        ]);

        $pushTracking = isset($request->updateTracking) ? $request->updateTracking : false;
        $response = null;
        $customerReturns =  new CustomerReturnController();
        if ($pushTracking)
            $xml = $customerReturns->createOrderXml($request->order["order"][0]);
        else
            $xml = $customerReturns->generateOrderXml($request->order["order"][0], $request->shipmentLines);

        //dd($xml);
        if (isset($xml)) {
            $response = $customerReturns->sendReceiptLinesXml($xml, 'POST', env("URL_DEPOSCO_UPDATE_ORDERS"));
        }
        $shipmentLines = $request->shipmentLines ?? [];
        $totalPackages = collect($shipmentLines)
            ->filter(function ($line) {
                return isset($line['qty']) && $line['qty'] > 0;
            })
            ->count();
        // 👇 Guardar en la tabla rma
        if (isset($response)) {
            // convertir a array
            $responseArray = json_decode(json_encode($response), true);

            if (isset($responseArray['message']['response']['entity'])) {
                $entity = $responseArray['message']['response']['entity'];

                Rma::create([
                    'deposco_rma_id'       => $entity,
                    'current_status'       => 'NEW',
                    'total_packages'       => $totalPackages,
                    'delivered_packages'   => 0,
                    'last_status_synced_at' => now(),
                ]);
            }
        }
        return response()->json([
            "data" => $response
        ]);
    }
}
