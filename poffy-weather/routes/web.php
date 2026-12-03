<?php

use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::get('/', [QuizController::class, 'home'])->name('home');

Route::prefix('quiz')->name('quiz.')->controller(QuizController::class)->group(function () {
    Route::post('/start', 'start')->middleware('throttle:10,1,quiz-start')->block()->name('start');
    Route::get('/{uuid}', 'show')->whereUuid('uuid')->name('show');
    Route::post('/{uuid}/answer', 'answer')->whereUuid('uuid')->middleware('throttle:60,1,quiz-answer')->name('answer');
    Route::get('/{uuid}/results', 'results')->whereUuid('uuid')->name('results');
    Route::post('/{uuid}/replay', 'replay')->whereUuid('uuid')->middleware('throttle:10,1,quiz-start')->block()->name('replay');
});
