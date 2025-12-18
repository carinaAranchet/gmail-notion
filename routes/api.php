<?php

use App\Http\Controllers\Api\GmailToNotionTaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Estas rutas están pensadas para ser consumidas por clientes externos
| (extensiones, frontend, integraciones, etc.)
*/

Route::get('/ping', function () {
    return response()->json([
        'ok' => true,
        'message' => 'API funcionando'
    ]);
});


Route::post('/notion/tasks/from-gmail', [GmailToNotionTaskController::class, 'store']);