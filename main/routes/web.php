<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PersonalInfoController;
use App\Http\Controllers\MatchRecController;
use App\Http\Controllers\TacticalBoardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TrainingMenuController;
use App\Http\Controllers\AIController;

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

    Route::get('/trainingmenu', [TrainingMenuController::class, 'show'])
        ->name('trainingmenu');

    Route::post('/trainingmenu/item/store', [TrainingMenuController::class, 'storeItem'])
        ->name('trainingmenu.item.store');

    Route::post('/trainingmenu/item/{id}/delete', [TrainingMenuController::class, 'destroyItem'])
        ->name('trainingmenu.item.destroy');

    Route::post('/trainingmenu/store', [TrainingMenuController::class, 'store'])
        ->name('trainingmenu.store');

    Route::post('/trainingmenu/{id}/delete', [TrainingMenuController::class, 'destroy'])
        ->name('trainingmenu.destroy');

    Route::get('/match-records/{id}/show', [AIController::class, 'show'])
        ->name('match.analysis.show');

    Route::post('/match-records/{id}/regenerate', [AIController::class, 'regenerate'])
        ->name('match.analysis.regenerate');
});