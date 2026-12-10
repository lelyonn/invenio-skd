<?php

use App\Http\Controllers\Api\DecoyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Rute umpan (Decoy) web root untuk menjebak scanner otomatis
foreach ([
    '/wp-admin',
    '/wp-login.php',
    '/wp-config.php',
    '/xmlrpc.php',
    '/admin-panel',
    '/administrator',
    '/admin/login',
    '/cpanel',
    '/phpmyadmin',
    '/pma',
    '/adminer.php',
    '/dbadmin',
    '/.env',
    '/.env.backup',
    '/.git/config',
    '/config.php',
    '/phpinfo.php',
    '/backup.sql',
    '/backup.zip',
    '/dump.sql',
    '/database.sql',
    '/telescope',
    '/horizon',
    '/actuator/env',
    '/swagger.json',
    '/graphql',
    '/debug/env',
    '/uasSKD/',
] as $decoyPath) {
    Route::any($decoyPath, DecoyController::class);
}
