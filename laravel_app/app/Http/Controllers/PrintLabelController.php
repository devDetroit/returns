<?php

namespace App\Http\Controllers;

use App\Models\ComputerPrinter;
use App\Models\PrintLabelHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Services\PrintNodeService;

class PrintLabelController extends Controller
{

    protected $printNodeService;
    protected $printer;

    public function __construct(PrintNodeService $printNodeService)
    {
        $this->printNodeService = $printNodeService;
        $this->printer = $this->getPrinter();
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('reman_labels.print', [
            "computer" => $this->printer
        ]);
    }


    public function validateUPC()
    {

        return 1;
        if (!request()->has('upc')  && !request()->has('warehouse'))
            return;

        $table = request()->warehouse == 'jrz' ? 'upclocations' : 'upcdetroitlocationsoriginal';

        $upc = DB::table($table)
            ->where([
                ['UPC', request()->upc],
                ['UPC', '>', 0],
            ])
            ->limit(1)
            ->get();

        $partNumber = DB::table($table)
            ->where('Item', request()->upc)
            ->limit(1)
            ->get();


        return response()->json([
            "upc" => isset($upc[0]->Item) ? $upc : $partNumber,
        ]);
    }

    private function validateRequesterID()
    {
        if (!isset(request()->user()->id)) {
            return response()->route('login');
        }
    }
    public function getPrinter()
    {
        return ComputerPrinter::where('computer_ip', request()->getClientIp())->with('printer')->get();
    }

    public function printZpl($zplCode)
    {

        $printer = $this->printNodeService->getPrinters($this->printer[0]["computer_id_printnode"], $this->printer[0]["printer_id_printnode"]);

        if ($printer === null) {
            return response()->json(['error' => 'No Zebra printer found.'], 404);
        }

        $encodedZplCode = base64_encode($zplCode);
        $printJob = $this->printNodeService->createPrintJob(
            $printer[0]["id"],
            'ZPL Print Job',
            'raw_base64',
            $encodedZplCode,
            'API Example'
        );

        return response()->json(['message' => 'Print job sent.', 'job' => $printJob]);
    }

    public function printLabel()
    {

        if (request()->warehouse == 'jrz') {
            $this->printLabelJRZ();
        } else {

            $this->printLabelDT();
        }
    }
    public function printLabelJRZ()
    {

        $this->validateRequesterID();

        try {
            //$printer = $this->getPrinter();
            $message = '';
            $returnValue = 0;
            $clientIP = request()->ip();
            $location = isset(request()->location) ? request()->location : '';
            $getCurrentDate = date('m/d/y');
            $data  = '';
            $facility = '';
            if (isset($this->printer[0])) {

                //$conn = fsockopen($printer[0]->printer, 9100, $errno, $errstr);
                $pnXPosition = strlen(request()->partNumber) < 6 ? 'FO130' : 'FO85';

                /* 
                if (Str::contains(request()->getClientIp(), '80') || Str::contains(request()->getClientIp(), '81') || Str::contains(request()->getClientIp(), '82')) {
                    $data = '^XA
                        ^FO85,37^A0,37^FDPart #' . request()->partNumber . '^FS
                        ^FO530,37^A0,17^FD' . $getCurrentDate . '^FS
                        ^BY3,2,65
                        ^FO50,80^BCN,80,N,N^FD' . request()->upc . '^FS
                        ^FO30,165^A0,22^FD' . $location . '^FS
                        ^FO420,165^A0,22^FDMade in China^FS
                    ^XZ
                    ';
                } else { */
                if (Str::startsWith($clientIP, '10.10')) {
                    $facility = 'DT';
                } elseif (Str::startsWith($clientIP, '10.0')) {
                    $facility = 'EP';
                } else {
                    $facility = 'RM';
                }
                $data = ' 
                        ^XA
                            ^' . $pnXPosition . ',57^A0,57^FDPart #:' . request()->partNumber . '^FS
                            ^FO530,57^A0,20^FD' . $getCurrentDate . '^FS
                            ^BY3,2,65
                            ^FO50,110^BCN,120,N,N^FD' . request()->upc . '^FS
                            ^FO10,245^A0,32^FD' . $location . '^FS
                            ^FO310,245^A0,32^FDMade in China^FS
                            ^FO520,250^A0,20^FD' . $facility . '^FS
                        ^XZ
                        ';
                /* } */

                /* fputs($conn, $data, strlen($data));
                fclose($conn); */
                $this->printZpl($data);
                $returnValue = 1;
                $message = 'Etiqueta impresa exitosamente';

                $this->saveHistory();
                //$this->updateCounter();
            }
        } catch (\Throwable $th) {
            $message = $th->getMessage();
        }

        return response()->json([
            'message' => $message,
            'returnValue' => $returnValue,
        ]);
    }
    public function printLabelDT()
    {
        try {
            //$printer = $this->getPrinter();
            $message = '';
            $zpl = '';
            $clientIP = request()->ip();
            $returnValue = 0;
            $facility = '';
            $location = isset(request()->location) ? request()->location : '';
            if (isset($this->printer[0])) {
                //$conn = fsockopen($printer[0]->printer, 9100, $errno, $errstr);
                $pnSize = strlen(request()->partNumber) > 6 ? '40' : '57';;
                $pnYPosition = strlen(request()->partNumber) > 6 ? '50' : '37';;
                $pnXPosition = strlen(request()->partNumber) < 6 ? 'FO90' : 'FO20'; ////FO75;
                $locXPosition = strlen($location) < 12 ? 'FO150' : 'FO50';

                if ($clientIP == '10.0.60.102') {
                    $facility = 'EP1';
                } elseif ($clientIP == '10.0.61.36') {
                    $facility = 'EP2';
                } elseif ($clientIP == '10.0.61.35') {
                    $facility = 'EP3';
                } elseif ($clientIP == '192.168.62.127') { //////// BORRAR
                    $facility = 'MLP';
                } else {
                    $facility = 'EP4';
                }

                $date = Carbon::now();

                $data = ' 
                ^XA
                ^' . $pnXPosition . ',' . $pnYPosition . '^A0,' . $pnSize . '^FDPart #:' . request()->partNumber . '^FS
                ^BY3,2,65
                ^FO50,90^BCN,120,N,N^FD' . request()->upc . '^FS
                ^' . $locXPosition . ',220^A0,30^FD' . $location . '^FS
                ^FO430,60^A0,30^FD' . $date->format('m/d/Y') . '^FS
                ^FO520,230^A0,20^FD' . $facility . '^FS
                ^XZ
                ';


                $dataDetroit = ' 
                ^XA
                ^FO200,100^A0,40^FDPart #' . request()->partNumber . '^FS
                ^BY2,2,50
                ^FO230,150^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO230,245^A0,35^FD' . $location . '^FS
                ^FO450,250^A0,20^FDDT^FS
                ^XZ
                ';


                $data6048 = ' 
                ^XA
                ^FO100,50^A0,40^FDPart #' . request()->partNumber . '^FS
                ^BY2,2,50
                ^FO50,100^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO50,195^A0,35^FD' . $location . '^FS
                ^FO350,200^A0,20^FDDT^FS
                ^XZ
                ';

                $data6117 = ' 
                ^XA
                ^FO60,100^A0,40^FDPart #' . request()->partNumber . '^FS
                ^FO400,100^A0,25^FD' . date('Y-m-d') . '^FS
                ^BY3,2,50
                ^FO50,140^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO200,240^A0,40^FD' . $location . '^FS
                ^FO500,240^A0,20^FDELP3^FS
                ^XZ
                ';


                $data6118 = ' 
                ^XA
                ^FO80,115^A0,40^FDPart #' . request()->partNumber . '^FS
                ^FO400,115^A0,30^FD' . date('Y-m-d') . '^FS
                ^BY3,2,50
                ^FO50,165^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO50,260^A0,35^FD' . $location . '^FS
                ^FO350,265^A0,20^FDELP2^FS
                ^XZ
                ';

                $data8018 = ' 
                ^XA
                ^FO100,115^A0,50^FDPart #' . request()->partNumber . '^FS
                ^BY3,2,50
                ^FO50,165^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO50,260^A0,35^FD' . $location . '^FS
                ^FO350,265^A0,20^FDDT^FS
                ^XZ
                ';

                $data9048 = ' 
                ^XA
                ^FO170,90^A0,40^FDPart #:' . request()->partNumber . '^FS
                ^BY3,2,65
                ^FO130,130^BCN,120,N,N^FD' . request()->upc . '^FS
                ^FO230,250^A0,40^FD' . $location . '^FS
                ^FO510,90^A0,30^FD' . $date->format('m/d/Y') . '^FS
                ^FO600,260^A0,20^FD' . $facility . '^FS
                ^XZ
                ';



                switch (trim($this->printer[0]->printer->printer)) {
                    case "10.13.60.48":
                        $zpl = $data6048;
                        break;
                    case "10.13.60.31":
                        $zpl = $dataDetroit;
                        break;
                    case '10.0.61.19':
                        $zpl = $data9048;
                        break;
                    case "192.168.80.18":
                        $zpl = $data8018;
                        break;
                    case "10.0.61.17":
                        $zpl = $data6117;
                        break;
                    case "10.0.61.18":
                        $zpl = $data6118;
                        break;
                    default:
                        $zpl = $data;
                        break;
                }


                /*  fclose($conn); */
                $this->printZpl($zpl);
                $returnValue = 1;
                $message = 'Etiqueta impresa exitosamente';

                PrintLabelHistory::create([
                    "user_id" => request()->user()->id,
                    "printer_from" => request()->getClientIp(),
                    "upc_scanned" => request()->upc,
                    "part_number" => request()->partNumber,
                    "location" =>  isset(request()->location) ? request()->location : ''
                ]);
            }
        } catch (\Throwable $th) {
            $message = $th->getMessage();
        }

        return response()->json([
            'message' => $message,
            'returnValue' => $returnValue,
        ]);
    }
    public function printLabelDTBKP()
    {
        try {
            //$printer = $this->getPrinter();
            $message = '';
            $clientIP = request()->ip();
            $returnValue = 0;
            $facility = '';
            $location = isset(request()->location) ? request()->location : '';
            if (isset($this->printer[0])) {
                //$conn = fsockopen($printer[0]->printer, 9100, $errno, $errstr);
                $pnSize = strlen(request()->partNumber) > 6 ? '40' : '57';;
                $pnYPosition = strlen(request()->partNumber) > 6 ? '70' : '57';;
                $pnXPosition = strlen(request()->partNumber) < 6 ? 'FO90' : 'FO20'; ////FO75;
                $locXPosition = strlen($location) < 12 ? 'FO150' : 'FO50';

                if ($clientIP == '10.0.60.102') {
                    $facility = 'EP1';
                } elseif ($clientIP == '10.0.61.36') {
                    $facility = 'EP2';
                } elseif ($clientIP == '10.0.61.35') {
                    $facility = 'EP3';
                } elseif ($clientIP == '192.168.62.127') { //////// BORRAR
                    $facility = 'MLP';
                } else {
                    $facility = 'EP4';
                }

                $date = Carbon::now();
                $data = ' 
                ^XA
                ^' . $pnXPosition . ',' . $pnYPosition . '^A0,' . $pnSize . '^FDPart #:' . request()->partNumber . '^FS
                ^BY3,2,65
                ^FO50,110^BCN,120,N,N^FD' . request()->upc . '^FS
                ^' . $locXPosition . ',245^A0,50^FD' . $location . '^FS
                ^FO430,80^A0,30^FD' . $date->format('m/d/Y') . '^FS
                ^FO520,250^A0,20^FD' . $facility . '^FS
                ^XZ
                ';



                $dataDetroit = ' 
                ^XA
                ^FO280,100^A0,40^FDPart #' . request()->partNumber . '^FS
                ^BY2,2,50
                ^FO230,150^BCN,90,N,N^FD' . request()->upc . '^FS
                ^FO230,245^A0,35^FD' . $location . '^FS
                ^FO530,250^A0,20^FDDT^FS
                ^XZ
                ';

                /*   fputs($conn, $printer[0]->printer == "10.13.60.31" ? $dataDetroit : $data, strlen($data));
                fclose($conn); */
                $returnValue = 1;
                $message = 'Etiqueta impresa exitosamente';
                $this->printZpl($data);
                PrintLabelHistory::create([
                    "user_id" => request()->user()->id,
                    "printer_from" => request()->getClientIp(),
                    "upc_scanned" => request()->upc,
                    "part_number" => request()->partNumber,
                    "location" =>  isset(request()->location) ? request()->location : ''
                ]);
            }
        } catch (\Throwable $th) {
            $message = $th->getMessage();
        }

        return response()->json([
            'message' => $message,
            'returnValue' => $returnValue,
        ]);
    }
    private  function saveHistory()
    {
        PrintLabelHistory::create([
            "user_id" => request()->user()->id,
            "printer_from" => request()->getClientIp(),
            "upc_scanned" => request()->upc,
            "part_number" => request()->partNumber,
            "location" =>  isset(request()->location) ? request()->location : ''
        ]);
    }
    private function updateCounter()
    {
        DB::table('targets')->where([
            ['station', Str::of(request()->user()->complete_name)->ucfirst()],
            ['production_day', date('Y-m-d')]
        ])->increment('total_printed');
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('reman_labels.add-upcnumbers');
    }
}
