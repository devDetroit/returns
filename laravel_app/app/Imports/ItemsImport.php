<?php

namespace App\Imports;

use App\Models\UpcDetroitLocations;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Http;

class ItemsImport implements ToModel, WithHeadingRow
{
    public function findUPC($item)
    {
        $auth = base64_encode('cesperez:Manchas30junio!');
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . $auth,
        ])->get('https://api.deposco.com/integration/DAX/items/' . $item);

        // Verifica si la solicitud fue exitosa
        if ($response->successful()) {
            // Retorna el JSON decodificado

            return $response->json();
        }

        return null;
    }

    public function model(array $row)
    {


        // Verifica si el registro ya existe en la base de datos
        $udl = UpcDetroitLocations::where('Item', $row['upc'])->exists();



        if ($udl) {
            $data = $this->findUPC($row['upc']);
            $part = UpcDetroitLocations::where('Item', $row['upc'])->first();
            $part->UPC = $data['item'][0]['upcs']['upc'] ?? $part->upc;
            $part->LocationNumber = $row['location'] == 'N/L' ? null : $row['location'];

            $part->save();
            return $part;
        }
        // Si el registro no existe, obtiene los datos de UPC
        $data = $this->findUPC($row['upc']);
        $upc = $data['item'][0]['upcs']['upc'] ?? null;

        // Crea y retorna un nuevo modelo de UpcDetroitLocations
        $part = new UpcDetroitLocations([
            'LocationNumber' => $row['location'],
            'Item' => $row['upc'],
            'UPC' => $upc,
            'LocationStorageType' => 'Split Case Picking',
            'Facility' => 'DAXDT',
        ]);
        $part->save();
        return $part;
    }
}
