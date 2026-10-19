<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->get('dashboard', function (Request $request) {
    return redirect()->to($request->user()->homeUrl());
})->name('dashboard');

require __DIR__.'/settings.php';
