<?php

namespace App\Http\Controllers;

use Exception;
use App\Jobs\DeleteFile;
use App\Services\Qr as QrMaker;
use App\Http\Requests\Qr;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QrController extends Controller
{

    public function make(Qr $request): BinaryFileResponse|JsonResponse
    {
        try {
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
        } catch (Exception $e) {
            return $this->defaultResponse();
        }
    }
}