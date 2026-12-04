<?php

use Illuminate\Support\Facades\Route;

// Sin cuentas públicas: el único acceso es el panel
Route::redirect('/login', '/panel_hikari/login')->name('login');
