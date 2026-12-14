<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Panel admin (Blade shell + JS, konsumsi API /api/admin yang sudah ada).
Route::view('/admin', 'admin')->name('admin');
