<?php

use Cosmos\Cms\UI\Http\Controllers\BlocksController;
use Cosmos\Cms\UI\Http\Controllers\BuilderController;
use Cosmos\Cms\UI\Http\Controllers\PagesController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Cms::pages')->group(function () {
    Route::resource('cms-pages', PagesController::class)->except('show')->parameters(['cms-pages' => 'page']);
    Route::controller(BuilderController::class)->prefix('cms-pages/{page}/builder')->as('cms-builder.')->whereNumber('page')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::post('preview', 'preview')->name('preview');
        Route::get('media', 'media')->name('media');
    });
});
Route::middleware('acl:Cosmos_Cms::blocks')->group(function () {
    Route::resource('cms-blocks', BlocksController::class)->except('show')->parameters(['cms-blocks' => 'block']);
});
