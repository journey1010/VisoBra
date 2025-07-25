<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Obras;
use App\Http\Requests\Obra\ById;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\SearchObras;
use App\Http\Requests\SearchTotals;
use App\Services\SpreedSheetHandler;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class ObrasController extends Controller
{
    public function searchObras(SearchObras $request): JsonResponse
    {
        try{
            $results = Obras::searchByFilters(
                estadoInversion: $request->estadoInversion,
                funcion: $request->funcion,
                subprograma: $request->subprograma,
                programa: $request->programa,
                sector: $request->sector,
                codeUnique: $request->codeUnique,
                snip: $request->snip,
                nombreObra: $request->nombreObra,
                provincia: $request->provincia,
                nivelGobierno: $request->nivelGobierno,
                distrito:$request->distrito,
                page: $request->page ?? 1,
                itemsPerPage: $request->itemsPerPage ?? 20
            );

            if($results['total_items'] == 0){
                return response()->json([
                    'message' => 'No se encontraron resultados'
                ],404);
            }
            return response()->json($results, 200);
        }catch(Exception $e){
            return response()->json([
                'message' => 'Estamos experimentando problemas temporales.',
            ], 500);
        }
    }

    public function searchById(ById $request): JsonResponse
    {
        try{  
            $results = Obras::searchById($request->idObra, $request->onlyLocation);
            if(!$results){
                return response()->json([
                    'message' => 'No se encontraron resultados'
                ],404);
            }

            return response()->json($results, 200);
        }catch(Exception $e){
            return response()->json([
                'message' => 'Estamos experimentando problemas temporales.',
            ], 500);
        }
    }

    public function searchTotals(SearchTotals $request): JsonResponse
    {
        try{  
            $trueCount = ($request->distrito ? 1 : 0) + ($request->provincia ? 1 : 0) + ($request->departamento ? 1 : 0);
            if ($trueCount > 1) {
                $results  = Obras::totalsDefaults($request->nivelGobierno, $request->estado);
                return response()->json($results, 200);
            }
            if($request->provincia){
                $results = Obras::totalsProvincia($request->nivelGobierno, $request->estado);
            }
            if($request->distrito){
                $results = Obras::totalDistrito($request->nivelGobierno, $request->estado);
            }

            $totalSum = 0;
            $results->each(function($item) use (&$totalSum) {
                $totalSum += $item->total_items; 
            });
  
           return response()->json([ 
                'items' => $results,
                'totals' => $totalSum    
            ], 200);
            
        }catch(Exception $e){
            return response()->json([
                'message' => 'Estamos experimentando problemas temporales.',
            ], 500);
        }
    }

    public function reportFile(SearchObras $request)
    {
        try{
            $results = Obras::searchByFilters(
                estadoInversion: $request->estadoInversion,
                funcion: $request->funcion,
                subprograma: $request->subprograma,
                programa: $request->programa,
                sector: $request->sector,
                codeUnique: $request->codeUnique,
                snip: $request->snip,
                nombreObra: $request->nombreObra,
                provincia: $request->provincia,
                nivelGobierno: $request->nivelGobierno,
                distrito:$request->distrito,
            );

            if($results->first() === null){
                return response()->json([
                    'message' => 'Sin resultados'
                ], 404);
            }

            $timestamp = now()->format('Y-m-d_H-i-s');
            $filename  = "report-{$timestamp}.xlsx";
            $path      = storage_path("app/public/{$filename}");

            $spreed = new SpreedSheetHandler;
            $spreed->makeReport($results, $path);

            $mime = File::mimeType($path) ?? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

            $headers = [
                'Content-Type'        => $mime,
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ];

            return Response::download($path, $filename, $headers)
                ->deleteFileAfterSend(true);
            
        }catch(Exception $e){
            return response()->json([
                'message' => 'Estamos experimentando problemas temporales'
            ], 500);
        }
    }
}          