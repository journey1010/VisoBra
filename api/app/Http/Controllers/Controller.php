<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    public function defaultResponse(): JsonResponse
    {
        return response()->json(['message' => 'Estamos experimentando problemas temporales'], 500);
    }
}