<?php

use Cosmos\Cms\UI\Http\Controllers\BlocksController;
use Cosmos\Cms\UI\Http\Controllers\PagesController;
use Cosmos\Cms\UI\Http\Controllers\SectionsController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Cms::pages')->group(function () {
    Route::resource('cms-pages', PagesController::class)->except('show')->parameters(['cms-pages' => 'page']);
    Route::controller(SectionsController::class)->prefix('cms-pages/{page}/sections')->as('cms-sections.')
        ->whereNumber(['page', 'section'])->group(function () {
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{section}/edit', 'edit')->name('edit');
            Route::put('{section}', 'update')->name('update');
            Route::delete('{section}', 'destroy')->name('destroy');
            Route::post('{section}/move/{direction}', 'move')->whereIn('direction', ['up', 'down'])->name('move');
            Route::post('{section}/toggle', 'toggle')->name('toggle');
        });
});
Route::middleware('acl:Cosmos_Cms::blocks')->group(function () {
    Route::resource('cms-blocks', BlocksController::class)->except('show')->parameters(['cms-blocks' => 'block']);
});
