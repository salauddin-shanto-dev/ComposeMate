<?php

namespace App\Providers;

use App\Services\LLM\Contracts\LLMServiceInterface;
use App\Services\LLM\LLMManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LLMManager::class);

        $this->app->bind(
            LLMServiceInterface::class,
            fn (Application $app): LLMServiceInterface => $app->make(LLMManager::class)->driver(),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('ai', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip() ?: 'global');
        });
    }
}
