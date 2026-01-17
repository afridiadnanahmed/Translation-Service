<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    $readmePath = base_path('README.md');
    $markdown = file_exists($readmePath) ? file_get_contents($readmePath) : '# Translation Service';
    $content = Str::markdown($markdown);

    return view('home', ['content' => $content]);
});

// API Documentation
Route::get('/docs', function () {
    return view('docs.api');
})->name('docs');

Route::get('/docs/openapi.json', function () {
    $path = storage_path('api-docs/api-docs.json');

    if (!file_exists($path)) {
        abort(404, 'OpenAPI spec not found');
    }

    return response()->file($path, [
        'Content-Type' => 'application/json',
    ]);
})->name('docs.openapi');
