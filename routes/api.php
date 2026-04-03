<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\AdminWalletController;

Route::group(['prefix' => 'auth'], function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::group(['middleware' => 'auth:api'], function() {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::group(['middleware' => 'auth:api'], function () {
    Route::get('wallet', [WalletController::class, 'index']);
    Route::post('wallet/spend', [WalletController::class, 'spend']);
});

Route::group(['middleware' => ['auth:api', 'checkrole:admin'], 'prefix' => 'admin'], function () {
    Route::post('wallet/{user}/credit', [AdminWalletController::class, 'credit']);
    Route::post('wallet/{user}/debit', [AdminWalletController::class, 'debit']);
});
