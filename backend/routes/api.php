<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

Route::get('/health', function () {
    $payload = [
        'status' => 'ok',
        'service' => 'FitGolden REST API',
        'timestamp' => now()->toIso8601String(),
    ];

    if (config('app.debug')) {
        $payload['environment'] = config('app.env');
        $payload['version'] = '1.0.0';
    }

    return response()->json($payload);
});
