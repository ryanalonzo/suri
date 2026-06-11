<?php

namespace App\Providers;

use App\Contracts\RubricDraftingProvider;
use App\Services\Ai\AnthropicRubricDraftingProvider;
use App\Services\Ai\FakeRubricDraftingProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RubricDraftingProvider::class, function ($app) {
            $configured = config('suri.rubric_drafting.provider');
            $apiKey = (string) config('suri.evaluation.anthropic.api_key');

            $useAnthropic = $configured === 'anthropic'
                || ($configured === 'auto' && $apiKey !== '');

            if ($useAnthropic) {
                return new AnthropicRubricDraftingProvider(
                    $apiKey,
                    (string) config('suri.rubric_drafting.model'),
                );
            }

            return new FakeRubricDraftingProvider;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
