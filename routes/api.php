<?php

use App\Http\Controllers\RibbonRegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('v1/ribbon-registrations', RibbonRegistrationController::class);
Route::post('v1/ribbon-registrations/link-status', RibbonRegistrationController::class)->name('ribbon.link-status');
