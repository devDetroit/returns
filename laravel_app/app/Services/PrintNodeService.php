<?php

namespace App\Services;

use GuzzleHttp\Client;

class PrintNodeService
{
    protected $client;
    protected $apiKey;

    public function __construct()
    {
        $this->client = new Client(['base_uri' => 'https://api.printnode.com']);
        $this->apiKey = env('PRINTNODE_API_KEY');
    }

    public function getPrinters($computer, $printer)
    {
        $response = $this->client->get("/computers/" . $computer . "/printers/" . $printer, [
            'auth' => [$this->apiKey, '']
        ]);
        return json_decode($response->getBody(), true);
    }

    public function createPrintJob($printerId, $title, $contentType, $content, $source)
    {
        $response = $this->client->post('/printjobs', [
            'auth' => [$this->apiKey, ''],
            'json' => [
                'printer' => $printerId,
                'title' => $title,
                'contentType' => $contentType,
                'content' => $content,
                'source' => $source,
            ],
        ]);
        return json_decode($response->getBody(), true);
    }
}
