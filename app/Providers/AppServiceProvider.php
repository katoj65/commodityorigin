<?php

namespace App\Providers;

use App\Models\AgriculturalInput;
use App\Models\Batch;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\GalleryImage;
use App\Models\Lot;
use App\Models\LotRequest;
use App\Models\PurchaseAgreement;
use App\Models\PurchaseDueDiligenceReview;
use App\Models\Season;
use App\Models\SampleRequest;
use App\Gateway\ChatGeminiGateway;
use App\Gateway\ChatOpenRouterGateway;
use App\Policies\AgriculturalInputPolicy;
use App\Policies\BatchPolicy;
use App\Policies\FarmCollectionPolicy;
use App\Policies\FarmerPolicy;
use App\Policies\GalleryImagePolicy;
use App\Policies\LotPolicy;
use App\Policies\LotRequestPolicy;
use App\Policies\PurchaseAgreementPolicy;
use App\Policies\PurchaseDueDiligencePolicy;
use App\Policies\SeasonPolicy;
use App\Policies\SampleRequestPolicy;
use App\Services\AiChatPerformanceMetrics;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Ai\Ai;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Providers\GeminiProvider;
use Laravel\Ai\Providers\OpenRouterProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AiChatPerformanceMetrics::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\DB::listen(function (QueryExecuted $query): void {
            app(AiChatPerformanceMetrics::class)->recordDatabaseQuery((float) $query->time);
        });

        Event::listen(StepCompleted::class, function (StepCompleted $event): void {
            app(AiChatPerformanceMetrics::class)->recordProviderStep($event->time);
        });
        Event::listen(ToolInvoked::class, function (ToolInvoked $event): void {
            app(AiChatPerformanceMetrics::class)->recordToolCall($event->time);
        });

        if (config('ai.providers.gemini')) {
            config(['ai.providers.gemini-chat' => [...config('ai.providers.gemini'), 'driver' => 'gemini-chat']]);
            Ai::extend('gemini-chat', fn ($app, array $config) => new GeminiProvider(
                new ChatGeminiGateway($app['events']),
                [...$config, 'name' => 'gemini'],
                $app['events'],
            ));
        }

        if (config('ai.providers.openrouter')) {
            config(['ai.providers.openrouter-chat' => [...config('ai.providers.openrouter'), 'driver' => 'openrouter-chat']]);
            Ai::extend('openrouter-chat', function ($app, array $config) {
                $provider = new OpenRouterProvider([...$config, 'name' => 'openrouter'], $app['events']);
                $provider->useTextGateway(new ChatOpenRouterGateway($app['events']));

                return $provider;
            });
        }

        Gate::policy(AgriculturalInput::class, AgriculturalInputPolicy::class);
        Gate::policy(Batch::class, BatchPolicy::class);
        Gate::policy(FarmCollection::class, FarmCollectionPolicy::class);
        Gate::policy(Farmer::class, FarmerPolicy::class);
        Gate::policy(GalleryImage::class, GalleryImagePolicy::class);
        Gate::policy(Lot::class, LotPolicy::class);
        Gate::policy(LotRequest::class, LotRequestPolicy::class);
        Gate::policy(PurchaseAgreement::class, PurchaseAgreementPolicy::class);
        Gate::policy(PurchaseDueDiligenceReview::class, PurchaseDueDiligencePolicy::class);
        Gate::policy(Season::class, SeasonPolicy::class);
        Gate::policy(SampleRequest::class, SampleRequestPolicy::class);
    }
}
