<?php

use Cosmos\Cms\UI\Http\Controllers\BlocksController;
use Cosmos\Cms\UI\Http\Controllers\BuilderController;
use Cosmos\Cms\UI\Http\Controllers\PagesController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Cms::pages')->group(function () {
    Route::resource('cms-pages', PagesController::class)->except('show')->parameters(['cms-pages' => 'page']);
    Route::controller(BuilderController::class)->prefix('cms-builder')->as('cms-builder.')->group(function () {
        Route::post('preview', 'preview')->name('preview');
        Route::get('media', 'media')->name('media');
        Route::get('templates', 'templates')->name('templates');
        Route::post('templates', 'storeTemplate')->name('templates.store');
        Route::delete('templates/{template}', 'destroyTemplate')->whereNumber('template')->name('templates.destroy');
    });
});
Route::middleware('acl:Cosmos_Cms::blocks')->group(function () {
    Route::resource('cms-blocks', BlocksController::class)->except('show')->parameters(['cms-blocks' => 'block']);
});
