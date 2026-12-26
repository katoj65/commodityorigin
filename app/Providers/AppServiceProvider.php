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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
