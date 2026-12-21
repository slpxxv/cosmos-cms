<?php

use Cosmos\Cms\UI\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// A "/" route of the application takes precedence over this one.
Route::get('/', HomeController::class)->name('cms.home');
