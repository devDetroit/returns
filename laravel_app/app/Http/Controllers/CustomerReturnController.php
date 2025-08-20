<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;

class CustomerReturnController extends Controller
{
    protected $keyDeposco;
    protected $keyShipstation;
    protected $baseUrl = "https://releasesupport.deposco.com/integration/DAX";
    protected $shipStationUrl = "https://ssapi.shipstation.com/shipments/createlabel";

    public function __construct()
    {
        $this->keyDeposco = env("DEPOSCO_KEY");
        $this->keyShipstation = env("SHIPSTATION_KEY");
    }

    public function getSalesOrder(Request $request)
    {
        $type = isset($request->type) ? $request->type : "Customer%20Return";
        $response = Http::withHeaders([
            'Authorization' => $this->keyDeposco,
            'Accept' => 'application/json',
        ])->get("$this->baseUrl/search/order?customerOrderNumber=$request->order_number&type=$type");
        return $response->failed() ? null : $response->json();
    }

    public function getShipmentLines(Request $request)
    {
        $urlShipment = isset($request->useShipmentAPI) ? '/shipments/' : '/search/shipment?orderHeaders.customerOrderNumber=';
        $response = Http::withHeaders([
            'Authorization' => $this->keyDeposco,
            'Accept' => 'application/json',
        ])->get("$this->baseUrl$urlShipment$request->order_number");
        return $response->failed() ? null : $response->json();
    }

    public function getSelect(Request $request, $plataform, $params)
    {
        $response = Http::withHeaders([
            'Authorization' => $this->keyDeposco,
            'Accept' => 'application/json',
        ])->get("$this->baseUrl/shipment?orderHeaders.customerOrderNumber=$request->order_number");
        return $response->failed() ? null : $response->json();
    }


    public function createShipLabel(Request $request)
    {
        $params = $request->input('params');
        $params['shipDate'] = date('Y-m-d');

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => $this->keyShipstation,
            'Accept' => 'application/json',
        ])->post($this->shipStationUrl, $params);

        $responseData = $response->json();


        if ($response->successful() && isset($responseData["labelData"]) && $response->status() == 200) {

            $pdfContent = base64_decode($responseData['labelData']);
            Storage::put('public/shipping-labels/' . $params['orderNumber'] . '-' . $responseData["trackingNumber"] . '.pdf', $pdfContent);
            $pdfUrl = asset('storage/shipping-labels/' . $params['orderNumber'] . '-' . $responseData["trackingNumber"] . '.pdf');
        }

        return response()->json([
            "status" => $response->status(),
            "message" => $response->json(),
            "pdf_url" => $pdfUrl
        ]);
    }


    public function sendReceiptLinesXml($xmlData, $method, $url)
    {
        $client = new Client();
        $response = $client->request($method, $url, [
            'headers' => [
                'Authorization' => $this->keyDeposco,
                'Content-Type' => 'application/xml',
                'Accept' => 'application/json'
            ],
            'body' => $xmlData
        ]);

        return [
            "response" => $response->getStatusCode() >= 200 && $response->getStatusCode() < 300,
            "message" => json_decode($response->getBody()->getContents())
        ];
    }

    public function createReceiptLinesXml($data)
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><receiptLines xmlns:ns2="http://integration.deposco.com/receiptline"></receiptLines>');
        $receiptLine = $xml->addChild('receiptLine');

        $receiptLine->addChild('orderType', 'Customer Return');
        $receiptLine->addChild('orderNumber', htmlspecialchars($data['orderNumber'] ?? ''));
        $receiptLine->addChild('lineNumber', htmlspecialchars($data['lineNumber'] ?? ''));
        $receiptLine->addChild('itemNumber', htmlspecialchars($data['itemNumber'] ?? ''));
        $receiptLine->addChild('quantity', htmlspecialchars($data['qty'] ?? 0));
        $receiptLine->addChild('receivingFacility', 'DAXDT');
        $receiptLine->addChild('receivingLocation', htmlspecialchars($data['location'] ?? 'Receiving'));
        $receiptLine->addChild('receivedDate', date('Y-m-d'));
        $receiptLine->addChild('status', 'Received');

        return $xml->asXML();
    }

    public function generateOrderXml($order, $shipmentLines)
    {
        $cr = 'CR1' . $order["number"];
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><orders xmlns:ns2="http://integration.deposco.com/order"></orders>');

        $customerReturn = $xml->addChild('order');


        $customerReturn->addChild('businessUnit', 'DAX');
        $customerReturn->addChild('number', $cr);
        $customerReturn->addChild('type', 'Customer Return');
        $customerReturn->addChild('status', 'New');
        $customerReturn->addChild('orderPriority', '0');
        $customerReturn->addChild('parentOrderNumber', $order['id']);

        $shipToAddress = $customerReturn->addChild('shipToAddress');
        $shipToAddress->addChild('contactName', htmlspecialchars($order['shipToAddress']['contactName']) ?? '');
        $shipToAddress->addChild('attention', htmlspecialchars($order['shipToAddress']['attention']) ?? '');
        $shipToAddress->addChild('email', htmlspecialchars($order['shipToAddress']['email']) ?? '');
        $shipToAddress->addChild('phone', htmlspecialchars($order['shipToAddress']['phone']) ?? '');
        $shipToAddress->addChild('addressLine1', htmlspecialchars($order['shipToAddress']['addressLine1']) ?? '');
        $shipToAddress->addChild('addressLine2', htmlspecialchars($order['shipToAddress']['addressLine2']) ?? '');
        $shipToAddress->addChild('city', htmlspecialchars($order['shipToAddress']['city']) ?? '');
        $shipToAddress->addChild('stateProvinceCode', htmlspecialchars($order['shipToAddress']['stateProvinceCode']) ?? '');
        $shipToAddress->addChild('postalCode', htmlspecialchars($order['shipToAddress']['postalCode']) ?? '');
        $shipToAddress->addChild('countryCode', htmlspecialchars($order['shipToAddress']['countryCode']) ?? '');

        $billToAddress = $customerReturn->addChild('billToAddress');
        $billToAddress->addChild('contactName', htmlspecialchars($order['billToAddress']['contactName']) ?? '');
        $billToAddress->addChild('attention', htmlspecialchars($order['billToAddress']['attention']) ?? '');
        $billToAddress->addChild('email', htmlspecialchars($order['billToAddress']['email']) ?? '');
        $billToAddress->addChild('phone', htmlspecialchars($order['billToAddress']['phone']) ?? '');
        $billToAddress->addChild('addressLine1', htmlspecialchars($order['billToAddress']['addressLine1']) ?? '');
        $billToAddress->addChild('addressLine2', htmlspecialchars($order['billToAddress']['addressLine2']) ?? '');
        $billToAddress->addChild('stateProvinceCode', htmlspecialchars($order['billToAddress']['stateProvinceCode']) ?? '');
        $billToAddress->addChild('postalCode', htmlspecialchars($order['billToAddress']['postalCode']) ?? '');
        $billToAddress->addChild('countryCode', htmlspecialchars($order['billToAddress']['countryCode']) ?? '');


        $customerReturn->addChild('customerOrderNumber', $order['customerOrderNumber'] ?? '');
        $customerReturn->addChild('dropShip', $order['dropShip'] ?? '');
        $customerReturn->addChild('orderSubTotal', $order['orderSubTotal'] ?? '');
        $customerReturn->addChild('orderUntaxableTotal', $order['orderUntaxableTotal'] ?? '');
        $customerReturn->addChild('orderShipTotal', $order['orderShipTotal'] ?? '');
        $customerReturn->addChild('orderShippingTotal', $order['orderShippingTotal'] ?? '');
        $customerReturn->addChild('orderTaxTotal', $order['orderTaxTotal'] ?? '');
        $customerReturn->addChild('orderTotal', $order['orderTotal'] ?? '');
        $customerReturn->addChild('createdDateTime', $order['createdDateTime'] ?? '');
        $customerReturn->addChild('updatedDateTime', $order['updatedDateTime'] ?? '');

        $orderLines = $customerReturn->addChild('orderLines');
        if (count($shipmentLines) > 0) {
            foreach ($shipmentLines as $index => $line) {
                if (isset($line['qty']) && $line['qty'] > 0) {
                    $newIndex = $index + 1;
                    $orderLine = $orderLines->addChild('orderLine');
                    $orderLine->addChild('lineNumber', $cr . '--' . $newIndex);
                    $orderLine->addChild('lineStatus', "New");
                    $orderLine->addChild('orderPackQuantity', $line['qty']);
                    $orderLine->addChild('receivedPackQuantity', $line['receivedPackQuantity'] ?? 0);
                    $orderLine->addChild('receivedDamagedPackQuantity', $line['receivedDamagedPackQuantity'] ?? 0);
                    $orderLine->addChild('itemNumber', $line['itemNumber']);

                    $pack = $orderLine->addChild('pack');
                    $pack->addChild('type', $line['pack']['type']);
                    $pack->addChild('quantity', $line['pack']['quantity']);
                }
            }
        }


        return $xml->asXML();
    }

    public function createOrderXml($data)
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><orders xmlns:ns3="http://integration.deposco.com/order"></orders>');
        $cr = 'CR1' . $data["number"];
        $order = $xml->addChild('order');

        $order->addChild('businessUnit', 'DAX');
        $order->addChild('id', htmlspecialchars($data['id']));
        $order->addChild('number', htmlspecialchars($cr));
        $order->addChild('type', 'Customer Return');
        $order->addChild('status', htmlspecialchars($data['status']));
        $order->addChild('seller', htmlspecialchars($data['amount_refunded'] ?? 'N/A'));
        $order->addChild('billToPhone2', htmlspecialchars($data['trackingNumber'] ?? 'N/A'));

        $billToAddress = $order->addChild('billToAddress');
        $billToAddress->addChild('addressLine3', htmlspecialchars($data['deposco_return_status'] ?? 'N/A'));

        return $xml->asXML();
    }
    /* FUNCIONES PARA USAR DESPUES, OTIMIZACION Y CLEAN CODE */

    public function CreateTest($order, $validateKeys)
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><orders xmlns:ns2="http://integration.deposco.com/order"></orders>');
        $orderXml = $xml->addChild('order');

        $this->arrayToXml($order, $validateKeys, $orderXml);

        $xmlString = $xml->asXML();


        return $xmlString;
    }

    function arrayToXml($data, $validateKeys, \SimpleXMLElement &$xml)
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if (in_array($key, $validateKeys)) {
                    $subnode = $xml->addChild($key);
                    $this->arrayToXml($value, $validateKeys, $subnode);
                }
            } else {
                if (in_array($key, $validateKeys))
                    $xml->addChild($key, htmlspecialchars($value));
            }
        }
    }
}
