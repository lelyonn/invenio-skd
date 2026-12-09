<?php

use App\Http\Controllers\Api\DecoyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Rute umpan (Decoy) web root untuk menjebak scanner otomatis
Route::any('/wp-login.php', DecoyController::class);
Route::any('/phpmyadmin', DecoyController::class);
Route::any('/admin-panel', DecoyController::class);
Route::any('/administrator', DecoyController::class);
Route::any('/backup.sql', DecoyController::class);
