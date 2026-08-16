<?php

use Illuminate\Support\Facades\Route;

// PWA del trabajador
Route::get('/', fn () => view('app'));

// Panel del administrador
Route::get('/admin', fn () => view('admin'));
