<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\WritingAssistantController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/ai')
    ->middleware('throttle:ai')
    ->group(function (): void {
        Route::post('/generate', [WritingAssistantController::class, 'generate'])->name('api.v1.ai.generate');
        Route::post('/rewrite', [WritingAssistantController::class, 'rewrite'])->name('api.v1.ai.rewrite');
        Route::post('/improve', [WritingAssistantController::class, 'improve'])->name('api.v1.ai.improve');
    });
