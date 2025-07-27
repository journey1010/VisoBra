<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log; 
use Throwable; 

abstract class Controller
{

    public function defaultResponse(?Throwable $exception = null): JsonResponse
    {
        // Log the error details if an exception is provided
        if ($exception) {
            Log::error(
                'Error encountered: ' . $exception->getMessage(),
                [
                    'file'  => $exception->getFile(),
                    'line'  => $exception->getLine(),
                    'class' => get_class($exception), // Get the class of the exception
                ]
            );
        }

        return response()->json(['message' => 'Estamos experimentando problemas temporales'], 500);
    }
}