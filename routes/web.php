<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'Library Management API is running.',
        'data' => [
            'api_base_url' => url('/api'),
            'documentation' => 'See README.md and the postman folder.',
        ],
    ]);
});
