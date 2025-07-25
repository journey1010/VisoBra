<?php

namespace App\Http\Controllers;

use Exception;
use App\Jobs\DeleteFile;
use App\Services\Qr as QrMaker;
use App\Http\Requests\QrGeneral;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Qr as QrRequest;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Qr extends Controller
{
    protected $visobraUrl = 'https://ofi5.mef.gob.pe/inviertews/Repseguim/ResumF12B?codigo=';

    public function make(QrRequest $request): JsonResponse
    {
        try {
            $data = $this->visobraUrl . $request->cui;
            $logo = storage_path('img/logo.png');
            $logoResizeToWidth = $request->size ?? 400; 
            $qr = new QrMaker($data, $logo, 600);
            

            $qr->configure([
                'size' => $request->size ?? 400,
                'margin' => $request->margin ?? 10,
                'backgroundColor' => [255,255,255],
                'logoResizeToWidth' => $logoResizeToWidth/2,
                'logoPunchoutBackground' => false,
                'roundBlockSizeMode' => 'Margin',
                'blockColor' => [0,0,0]
            ]);

            $path = $qr->make();
            $relativePath = str_replace(storage_path('app/public'), 'storage', $path);

            DeleteFile::dispatch($path)->delay(now()->addMinutes(1));

            return response()->json([
                'url' => $relativePath,
            ]);
        } catch (Exception $e) {
            return $this->defaultResponse();
        }
    }

    public function makerGeneral(QrGeneral $request): BinaryFileResponse|JsonResponse
    {
        try{
            $logo = storage_path('img/logo.png');
            $logoResizeToWidth = $request->size ?? 400; 
            $qr = new QrMaker($request->url, $logo, 600);
    
            $qr->configure([
                'size' => $request->size ?? 400,
                'margin' => $request->margin ?? 10,
                'backgroundColor' => [255, 255, 255],
                'logoResizeToWidth' => $logoResizeToWidth / 2,
                'logoPunchoutBackground' => false,
                'roundBlockSizeMode' => 'Margin',
                'blockColor' => [0,0,0]
            ]);
    
            $path = $qr->make();
            $filename = basename($path);
    
            $headers = [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Access-Control-Allow-Origin' => '*', // Permitir acceso desde cualquier dominio
            ];
    
            return Response::download($path, $filename, $headers)->deleteFileAfterSend(true);
        }catch(Exception $e){
            return $this->defaultResponse();
        }
    }
    
}