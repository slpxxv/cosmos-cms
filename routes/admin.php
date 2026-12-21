<?php

use Cosmos\Cms\UI\Http\Controllers\BlocksController;
use Cosmos\Cms\UI\Http\Controllers\PagesController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Cms::pages')->group(function () {
    Route::resource('cms-pages', PagesController::class)->except('show')->parameters(['cms-pages' => 'page']);
});
Route::middleware('acl:Cosmos_Cms::blocks')->group(function () {
    Route::resource('cms-blocks', BlocksController::class)->except('show')->parameters(['cms-blocks' => 'block']);
});
