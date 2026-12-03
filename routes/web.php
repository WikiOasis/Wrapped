<?php

use App\Http\Controllers\Auth\WikiOasisOAuthController;
use App\Http\Controllers\WrappedController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WrappedController::class, 'landing'])->name('home');
Route::get('/wrapped/{year?}', [WrappedController::class, 'show'])->whereNumber('year')->name('wrapped');
Route::get('/demo/{year?}', [WrappedController::class, 'demo'])->whereNumber('year')->name('demo');

Route::get('/auth/login', [WikiOasisOAuthController::class, 'redirect'])->name('auth.login');
Route::get('/auth/callback', [WikiOasisOAuthController::class, 'callback'])->name('auth.callback');
Route::post('/auth/logout', [WikiOasisOAuthController::class, 'logout'])->name('auth.logout');
