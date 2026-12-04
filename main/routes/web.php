<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonalInfoController;
use App\Http\Controllers\MatchRecController;
use App\Http\Controllers\TacticalBoardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;

Route::get('/', [HomeController::class, 'index'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.post');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/personalinfo',[PersonalInfoController::class, 'show'])
        ->name('personalinfo');

    Route::post('/personalinfo/update', [PersonalInfoController::class, 'update'])
        ->name('personalinfo.update');

    Route::get('/matchrec', [MatchRecController::class, 'show'])
        ->name('matchrec');

    Route::post('/matchrec/store', [MatchRecController::class, 'store'])
        ->name('matchrec.store');

    Route::get('/tacticalboard', [TacticalBoardController::class, 'show'])
        ->name('tacticalboard');
        
    Route::post('/tacticalboard/store', [TacticalBoardController::class, 'store'])
        ->name('tacticalboard.store');

    Route::post('/tacticalboard/{id}/delete', [TacticalBoardController::class, 'destroy'])
        ->name('tacticalboard.destroy');
});