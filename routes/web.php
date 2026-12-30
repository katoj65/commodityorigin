<?php

use App\Http\Controllers\About\AboutController;
use App\Http\Controllers\Admin\LotBatchReconciliationController;
use App\Http\Controllers\Admin\DemoSettlementController;
use App\Http\Controllers\Agent\AgentController;
use App\Http\Controllers\AI\AiChatController;
use App\Http\Controllers\Analysis\AnalysisController;
use App\Http\Controllers\Auction\AuctionController;
use App\Http\Controllers\Auction\AuctionManagementController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Bid\BidController;
use App\Http\Controllers\Business\BusinessController;
use App\Http\Controllers\Buy\BuyController;
use App\Http\Controllers\BuyerRequests\BuyerRequestsController;
use App\Http\Controllers\BuyerRequests\PurchaseAgreementController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Checkout\CheckoutController;
use App\Http\Controllers\Contact\ContactController;
use App\Http\Controllers\Cooperative\CooperativeController;
use App\Http\Controllers\Country\CountryController;
use App\Http\Controllers\Currency\CurrencyController;
use App\Http\Controllers\Documentation\DocumentationController;
use App\Http\Controllers\Escrow\EscrowController;
use App\Http\Controllers\Exchange\ExchangeController;
use App\Http\Controllers\Exchange\NegotiationConversationController;
use App\Http\Controllers\Exchange\OfferProposalController;
use App\Http\Controllers\Exchange\SampleRequestController;
use App\Http\Controllers\Exchange\ExchangeTradeController;
use App\Http\Controllers\Exchange\ExchangeSnapshotController;
use App\Http\Controllers\ExporterController;
use App\Http\Controllers\Farm\FarmController;
use App\Http\Controllers\Farm\FarmActivityController;
use App\Http\Controllers\Farm\GeocodeController;
use App\Http\Controllers\Farmer\FarmerController;
use App\Http\Controllers\Forecast\ForecastController;
use App\Http\Controllers\Gallery\GalleryController;
use App\Http\Controllers\Home\Dashboard as DashboardController;
use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\HowItWorks\HowItWorksController;
use App\Http\Controllers\Input\AgriculturalInputController;
use App\Http\Controllers\Inspection\InspectionController;
use App\Http\Controllers\Inspection\MarketLotInspectionController;
use App\Http\Controllers\Logistics\LogisticsController;
use App\Http\Controllers\Lot\LotController;
use App\Http\Controllers\Market\MarketController;
use App\Http\Controllers\Market\OffersController;
use App\Http\Controllers\MarketIntelligence\MarketIntelligenceController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Origin\OriginController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\Purchase\PurchaseController;
use App\Http\Controllers\Rfq\RfqController;
use App\Http\Controllers\Search\SearchController;
use App\Http\Controllers\Season\SeasonController;
use App\Http\Controllers\Sell\SellController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\SystemSettingsController;
use App\Http\Controllers\Store\StoreController;
use App\Http\Controllers\Task\TaskController;
use App\Http\Controllers\Wallet\WalletController;
use App\Http\Controllers\Weather\WeatherForecastController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public landing page.
Route::get('/', [HomeController::class, 'index'])->name('home');

// Design preview — a literal port of a Stitch mockup, kept isolated from
// the real app shell so it can be inspected without touching production
// pages. Not linked from anywhere; visit directly.
Route::get('/test', fn () => Inertia::render('Test/Index'))->name('test.index');
Route::get('/test/design', fn () => Inertia::render('Test/DesignPreview'))->name('test.design');
Route::get('/origins', [OriginController::class, 'index'])->name('origin.index');

// Public, opaque lot traceability identity encoded in printed QR labels.
Route::get('/traceability/{token}', [LotController::class, 'publicTraceability'])
    ->whereUuid('token')
    ->name('lot.public-traceability');

// "Continue with Google" — backs both the Login and Register pages'
// Google buttons (see GoogleAuthController). Guest-only: a logged-in
// user has no reason to run the OAuth handshake again.
Route::middleware('guest')->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

// How It Works — public explainer page, dedicated route prefix.
Route::prefix('how-it-works')->name('how-it-works.')->group(function () {
    Route::get('/', [HowItWorksController::class, 'index'])->name('index');
});

// About — public about page, dedicated route prefix.
Route::prefix('about')->name('about.')->group(function () {
    Route::get('/', [AboutController::class, 'index'])->name('index');
});

// Exchange snapshot — public live exchange preview, dedicated route prefix.
Route::prefix('exchange-snapshot')->name('exchange-snapshot.')->group(function () {
    Route::get('/', [ExchangeSnapshotController::class, 'index'])->name('index');
});

// Market Intelligence — public news/updates feed, dedicated route prefix.
Route::prefix('market-intelligence')->name('market-intelligence.')->group(function () {
    Route::get('/', [MarketIntelligenceController::class, 'index'])->name('index');
});

// Authenticated application routes.
Route::middleware([
    'auth',
    config('jetstream.auth_session'),
    'profile.complete',
])->group(function () {

    // Main dashboard.
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');

    // Exporter workspace.
    Route::prefix('exporters')->name('exporters.')->middleware('role:exporter,seller')->group(function () {
        Route::get('/', [ExporterController::class, 'index'])->name('index');
    });

    // KPI drill-down pages — one per headline KPI on the general dashboard.
    Route::get('/dashboard/{kpi}', [DashboardController::class, 'kpi'])->name('dashboard.kpi');

    // Retain legacy URLs as redirects to the current Coffee Market.
    Route::get('/live-market', fn () => redirect()->route('market.index'))->name('market.live');

    // Published physical lots are commercial offers backed by their
    // existing market listing and linked lot record.
    Route::get('/offers', [OffersController::class, 'index'])->name('offers.index');
    Route::get('/offers/mine', [OffersController::class, 'mine'])->name('offers.mine');
    Route::get('/offers/enquiries', [OffersController::class, 'enquiries'])->name('offers.enquiries');
    Route::get('/market-offers/{market}', [OffersController::class, 'show'])->whereNumber('market')->name('market-offers.show');
    Route::post('/offers/{market}/withdraw', [OffersController::class, 'withdraw'])->whereNumber('market')->name('offers.withdraw');
    Route::get('/offers/{offer}', [ExchangeController::class, 'offerProfile'])->whereNumber('offer')->name('offers.show');
    Route::post('/offers/{offer}/express-interest', [NegotiationConversationController::class, 'expressInterest'])->whereNumber('offer')->name('offers.express-interest');
    Route::post('/offers/{offer}/proposals', [OfferProposalController::class, 'store'])->whereNumber('offer')->name('offers.proposals.store');
    Route::prefix('negotiation-conversations')->name('negotiation-conversations.')->controller(NegotiationConversationController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::prefix('{conversation}')->group(function (): void {
            Route::get('/', 'show')->name('show');
            Route::post('/messages', 'message')->name('messages.store');
            Route::delete('/messages/{chat}', 'deleteMessage')->name('messages.destroy');
        });
    });

    // Exchange — institutional trading floor terminal, dedicated route prefix.
    Route::prefix('exchange')->name('exchange.')->group(function () {
        Route::get('/', [ExchangeController::class, 'index'])->name('index');
        Route::get('/offers', fn () => redirect()->route('offers.index'))->name('offers');
        Route::get('/offers/{offer}', [ExchangeController::class, 'offerProfile'])->name('exchange.offers.show');
        Route::post('/offers/{offer}/submit', [ExchangeController::class, 'submitOffer'])->name('offers.submit');
        Route::get('/trades', [ExchangeController::class, 'trades'])->name('trades');
        Route::get('/trades/{order}', [ExchangeTradeController::class, 'show'])->name('trades.show');
        Route::post('/trades/{order}/shipment-events', [ExchangeTradeController::class, 'storeShipmentEvent'])->name('trades.shipment-events.store');
        Route::post('/trades/{order}/confirm-delivery', [ExchangeTradeController::class, 'confirmDelivery'])->name('trades.delivery.confirm');
    });

    Route::prefix('sample-requests')->name('sample-requests.')->controller(SampleRequestController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{sampleRequest}', 'show')->name('show');
        Route::post('/{sampleRequest}/seller-response', 'sellerRespond')->name('seller-response');
        Route::post('/{sampleRequest}/clarification', 'provideClarification')->name('clarification');
        Route::post('/{sampleRequest}/prepare', 'prepare')->name('prepare');
        Route::post('/{sampleRequest}/dispatch', 'dispatch')->name('dispatch');
        Route::patch('/{sampleRequest}/tracking', 'updateTracking')->name('tracking');
        Route::post('/{sampleRequest}/confirm-delivery', 'confirmDelivery')->name('delivery.confirm');
        Route::post('/{sampleRequest}/cancel', 'cancel')->name('cancel');
        Route::post('/{sampleRequest}/documents', 'upload')->name('documents.store');
        Route::get('/{sampleRequest}/documents/{document}', 'download')->name('documents.download');
    });

    // Buyer inspection resolves the market listing first; its route key is
    // never the linked physical lot ID.
    Route::get('/inspection/{id}', [MarketLotInspectionController::class, 'show'])
        ->whereNumber('id')
        ->name('inspection.listing');

    // System settings.
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/price-indexes', [SettingsController::class, 'storePriceIndex'])
        ->middleware('role:admin')
        ->name('settings.price-indexes.store');
    Route::delete('/settings/price-indexes/{priceIndex}', [SettingsController::class, 'destroyPriceIndex'])
        ->middleware('role:admin')
        ->name('settings.price-indexes.destroy');
    Route::get('/system-settings', [SystemSettingsController::class, 'index'])
        ->middleware('role:admin')
        ->name('system-settings.index');
    Route::post('/system-settings/presets/{group}/{item}', [SystemSettingsController::class, 'storePreset'])
        ->middleware('role:admin')
        ->name('system-settings.presets.store');
    Route::patch('/system-settings/presets/{group}/{item}/{record}', [SystemSettingsController::class, 'updatePreset'])
        ->whereNumber('record')
        ->middleware('role:admin')
        ->name('system-settings.presets.update');
    Route::delete('/system-settings/presets/{group}/{item}/{record}', [SystemSettingsController::class, 'deactivatePreset'])
        ->whereNumber('record')
        ->middleware('role:admin')
        ->name('system-settings.presets.deactivate');

    // Request for Quote (RFQ).
    Route::prefix('rfq')->name('rfq.')->middleware('role:admin')->group(function () {
        Route::get('/', [RfqController::class, 'index'])->name('index');
        Route::post('/', [RfqController::class, 'store'])->name('store');
        Route::delete('/{lotRequest}', [RfqController::class, 'destroy'])->name('destroy');
        Route::post('/specifications', [RfqController::class, 'storeSpecification'])->name('specifications.store');
        Route::put('/specifications/{specification}', [RfqController::class, 'updateSpecification'])->name('specifications.update');
    });

    // Buyer coffee requests and seller quotations extend the existing
    // lot_requests RFQ records and keep inventory and order tables as the
    // commercial source of truth.
    Route::prefix('buyer-requests')->name('buyer-requests.')->middleware('auth')->group(function () {
        Route::get('/', [BuyerRequestsController::class, 'index'])->name('index');
        Route::post('/', [BuyerRequestsController::class, 'store'])->name('store');
        Route::get('/{lotRequest}', [BuyerRequestsController::class, 'show'])->name('show');
        Route::patch('/{lotRequest}/close', [BuyerRequestsController::class, 'close'])->name('close');
        Route::post('/{lotRequest}/quotes', [BuyerRequestsController::class, 'quote'])->name('quotes.store');
        Route::patch('/{lotRequest}/quotes/{quote}', [BuyerRequestsController::class, 'updateQuote'])->name('quotes.update');
        Route::patch('/{lotRequest}/quotes/{quote}/review', [BuyerRequestsController::class, 'reviewQuote'])->name('quotes.review');
        Route::post('/{lotRequest}/quotes/{quote}/request-changes', [BuyerRequestsController::class, 'requestQuoteChanges'])->name('quotes.request-changes');
        Route::post('/{lotRequest}/quotes/{quote}/approve', [BuyerRequestsController::class, 'approveQuote'])->name('quotes.approve');
        Route::post('/{lotRequest}/quotes/{quote}/confirm-terms', [BuyerRequestsController::class, 'confirmQuoteTerms'])->name('quotes.confirm-terms');
        Route::post('/{lotRequest}/quotes/{quote}/withdraw', [BuyerRequestsController::class, 'withdrawQuote'])->name('quotes.withdraw');
        Route::patch('/{lotRequest}/agreements/{agreement}/terms', [PurchaseAgreementController::class, 'updateTerms'])->name('agreements.terms');
        Route::post('/{lotRequest}/agreements/{agreement}/sign', [PurchaseAgreementController::class, 'sign'])->name('agreements.sign');
        Route::post('/{lotRequest}/agreements/{agreement}/request-changes', [PurchaseAgreementController::class, 'requestChanges'])->name('agreements.request-changes');
        Route::get('/{lotRequest}/agreements/{agreement}/document', [PurchaseAgreementController::class, 'download'])->name('agreements.document');
        Route::get('/{lotRequest}/agreements/{agreement}/documents/{document}', [PurchaseAgreementController::class, 'downloadPartyDocument'])->name('agreements.documents.download');
    });

    Route::prefix('admin/lot-batch-reconciliation')->name('admin.lot-batch-reconciliation.')->middleware('role:admin')->group(function () {
        Route::get('/', [LotBatchReconciliationController::class, 'index'])->name('index');
        Route::post('/{lotBatch}/decisions', [LotBatchReconciliationController::class, 'decide'])->name('decisions.store');
    });

    // Apps (agents) directory.
    Route::prefix('apps')->name('apps.')->group(function () {
        Route::get('/', [AgentController::class, 'index'])->name('index');
        Route::post('/', [AgentController::class, 'store'])->name('store');
    });

    // Agent details, management (admin only), and subscriptions.
    Route::prefix('agent')->name('agent.')->group(function () {
        Route::get('/{agent}', [AgentController::class, 'show'])->name('show');
        Route::patch('/{agent}', [AgentController::class, 'update'])->name('update');
        Route::delete('/{agent}', [AgentController::class, 'destroy'])->name('destroy');
        Route::post('/{agent}/functions', [AgentController::class, 'storeFunction'])->name('functions.store');
        Route::patch('/{agent}/functions/{function}', [AgentController::class, 'updateFunction'])->name('functions.update');
        Route::delete('/{agent}/functions/{function}', [AgentController::class, 'destroyFunction'])->name('functions.destroy');
        Route::post('/{agent}/subscribe', [AgentController::class, 'userSubscription'])->name('subscribe');
        Route::delete('/{agent}/subscribe', [AgentController::class, 'unsubscribe'])->name('unsubscribe');
    });

    // AI chat.
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [AiChatController::class, 'index'])->name('index');
        Route::post('/', [AiChatController::class, 'store'])->name('store');
        Route::post('/messages', [AiChatController::class, 'storeMessage'])->name('messages.store');
        Route::get('/search', [AiChatController::class, 'search'])->name('search');
        Route::patch('/{chat}', [AiChatController::class, 'update'])->name('update');
        Route::delete('/{chat}', [AiChatController::class, 'destroy'])->name('destroy');
    });

    // Calendar.
    Route::prefix('calendar')->name('calendar.')->group(function () {
        Route::get('/', [CalendarController::class, 'index'])->name('index');
        Route::post('/', [CalendarController::class, 'store'])->name('store');
        Route::patch('/{calendar}', [CalendarController::class, 'update'])->name('update');
        Route::delete('/{calendar}', [CalendarController::class, 'destroy'])->name('destroy');
    });

    // Tasks.
    Route::prefix('task')->name('task.')->group(function () {
        Route::get('/', [TaskController::class, 'index'])->name('index');
        Route::post('/', [TaskController::class, 'store'])->name('store');
        Route::get('/{task}', [TaskController::class, 'show'])->name('show');
        Route::patch('/{task}', [TaskController::class, 'update'])->name('update');
        Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');
    });

    // Contacts — every user's personal address book.
    Route::prefix('contact')->name('contact.')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('index');
        Route::post('/', [ContactController::class, 'store'])->name('store');
        Route::get('/{contact}', [ContactController::class, 'show'])->name('show');
        Route::patch('/{contact}', [ContactController::class, 'update'])->name('update');
        Route::delete('/{contact}', [ContactController::class, 'destroy'])->name('destroy');
    });

    // Market forecast.
    Route::prefix('forecast')->name('forecast.')->group(function () {
        Route::get('/', [ForecastController::class, 'index'])->name('index');
        Route::post('/', [ForecastController::class, 'store'])->name('store');
        Route::patch('/{forecast}', [ForecastController::class, 'update'])->name('update');
        Route::delete('/{forecast}', [ForecastController::class, 'destroy'])->name('destroy');
    });

    // Countries directory.
    Route::prefix('country')->name('country.')->group(function () {
        Route::get('/', [CountryController::class, 'index'])->name('index');
        Route::post('/', [CountryController::class, 'store'])->middleware('role:admin')->name('store');
        Route::patch('/{country}', [CountryController::class, 'update'])->middleware('role:admin')->name('update');
        Route::delete('/{country}', [CountryController::class, 'destroy'])->middleware('role:admin')->name('destroy');
    });

    // User profile routes. GET /user/profile intentionally reuses Jetstream's
    // own route name and URI — since routes/web.php is loaded after
    // Jetstream registers its routes, this same-URI/method registration
    // replaces Jetstream's vendor UserProfileController entirely, letting
    // our own controller decide (by role) which Vue page to render.
    Route::get('/user/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'store'])->name('profile.store');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/business', [ProfileController::class, 'updateBusiness'])->name('profile.business.update');
    Route::delete('/profile/business', [ProfileController::class, 'destroyBusiness'])->name('profile.business.destroy');
    Route::post('/profile/role', [ProfileController::class, 'updateRole'])->name('profile.role');
    Route::post('/profile/currency', [ProfileController::class, 'updateCurrency'])->name('profile.currency');

    // Farmer Management is restricted to administrators by FarmerPolicy.
    Route::prefix('farmer')->name('farmer.')->group(function () {
        Route::get('/', [FarmerController::class, 'index'])->name('index');
        Route::get('/create', [FarmerController::class, 'create'])->name('create');
        Route::post('/', [FarmerController::class, 'store'])->name('store');
        Route::post('/import', [FarmerController::class, 'import'])->name('import');
        Route::post('/duplicate-check', [FarmerController::class, 'duplicateCheck'])->name('duplicate-check');
        Route::get('/{farmer}', [FarmerController::class, 'show'])->name('show');
        Route::patch('/{farmer}', [FarmerController::class, 'update'])->name('update');
        Route::delete('/{farmer}', [FarmerController::class, 'destroy'])->name('destroy');
    });

    // Cooperative workspace routes.
    Route::prefix('cooperatives')->name('cooperative.')->middleware('auth')->group(function () {
        Route::get('/', [CooperativeController::class, 'index'])->name('index');
        Route::get('/create', [CooperativeController::class, 'create'])->name('create');
        Route::post('/', [CooperativeController::class, 'store'])->name('store');
        Route::patch('/{cooperative}', [CooperativeController::class, 'update'])->name('update');
        Route::post('/{cooperative}/members', [CooperativeController::class, 'storeMember'])->name('members.store');
        Route::post('/{cooperative}/members/{farmer}/attach', [CooperativeController::class, 'attachMember'])->name('members.attach');
        Route::patch('/{cooperative}/members/{member}', [CooperativeController::class, 'updateMember'])->name('members.update');
        Route::get('/{cooperative}/members/{member}', [CooperativeController::class, 'showMember'])->name('members.show');
        Route::get('/{cooperative}', [CooperativeController::class, 'show'])->name('show');
    });

    // Agricultural input store — visible to every logged-in user; only
    // admins may add, edit, or remove inputs. Registered as its own
    // top-level group *before* the `farm` group below (which has a
    // `/{farm}` wildcard route) so that `/farm/inputs` resolves here
    // instead of being greedily captured as `{farm} = "inputs"`.
    Route::prefix('farm/inputs')->name('farm.inputs.')->group(function () {
        Route::get('/', [AgriculturalInputController::class, 'index'])->name('index');
        Route::post('/', [AgriculturalInputController::class, 'store'])->name('store');
        Route::patch('/{agriculturalInput}', [AgriculturalInputController::class, 'update'])->name('update');
        Route::delete('/{agriculturalInput}', [AgriculturalInputController::class, 'destroy'])->name('destroy');
    });

    // Farm workspace routes. FarmPolicy restricts directory access and all
    // farm management operations to administrators.
    Route::prefix('farm')->name('farm.')->group(function () {
        Route::get('/', [FarmController::class, 'index'])->name('index');
        Route::get('/farm-list', [FarmController::class, 'myFarms'])->name('mine');
        Route::get('/find-by-code', [FarmController::class, 'findByCode'])->name('find-by-code');
        Route::get('/weather', [WeatherForecastController::class, 'index'])->name('weather');
        Route::post('/', [FarmController::class, 'store'])->name('store');
        Route::get('/{farm}/activity', FarmActivityController::class)->name('activity.index');
        Route::get('/{farm}', [FarmController::class, 'show'])->name('show');
        Route::patch('/{farm}/restore', [FarmController::class, 'restore'])->name('restore');
        Route::patch('/{farm}', [FarmController::class, 'update'])->name('update');
        Route::post('/{farm}/crop-distributions', [FarmController::class, 'storeCropDistribution'])->name('crop-distributions.store');
        Route::patch('/{farm}/crop-distributions/{distribution}', [FarmController::class, 'updateCropDistribution'])->name('crop-distributions.update');
        Route::delete('/{farm}/crop-distributions/{distribution}', [FarmController::class, 'destroyCropDistribution'])->name('crop-distributions.destroy');
        Route::patch('/{farm}/agro-ecological-metrics', [FarmController::class, 'updateAgroEcologicalMetrics'])->name('agro-ecological-metrics.update');
        Route::delete('/{farm}/agro-ecological-metrics/climate', [FarmController::class, 'destroyClimateMetrics'])->name('agro-ecological-metrics.climate.destroy');
        Route::post('/{farm}/documents', [FarmController::class, 'storeDocument'])->name('documents.store');
        Route::delete('/{farm}/documents/{document}', [FarmController::class, 'destroyDocument'])->name('documents.destroy');
        Route::post('/{farm}/certifications', [FarmController::class, 'storeCertification'])->name('certifications.store');
        Route::patch('/{farm}/certifications/{certification}', [FarmController::class, 'updateCertification'])->name('certifications.update');
        Route::delete('/{farm}/certifications/{certification}', [FarmController::class, 'destroyCertification'])->name('certifications.destroy');
        Route::get('/{farm}/certifications/{certification}/document', [FarmController::class, 'downloadCertificationDocument'])->name('certifications.document');
        Route::post('/{farm}/sustainability-practices', [FarmController::class, 'storeSustainabilityPractice'])->name('sustainability-practices.store');
        Route::delete('/{farm}/sustainability-practices/{practice}', [FarmController::class, 'destroySustainabilityPractice'])->name('sustainability-practices.destroy');
        Route::post('/{farm}/sustainability-metrics', [FarmController::class, 'storeSustainabilityMetric'])->name('sustainability-metrics.store');
        Route::patch('/{farm}/sustainability-metrics/{metric}', [FarmController::class, 'updateSustainabilityMetric'])->name('sustainability-metrics.update');
        Route::delete('/{farm}/sustainability-metrics/{metric}', [FarmController::class, 'destroySustainabilityMetric'])->name('sustainability-metrics.destroy');
        Route::post('/{farm}/soil-profiles', [FarmController::class, 'storeSoilProfile'])->name('soil-profiles.store');
        Route::patch('/{farm}/soil-profiles/{profile}', [FarmController::class, 'updateSoilProfile'])->name('soil-profiles.update');
        Route::delete('/{farm}/soil-profiles/{profile}', [FarmController::class, 'destroySoilProfile'])->name('soil-profiles.destroy');
        Route::post('/geocode', GeocodeController::class)->name('geocode');
        Route::delete('/{farm}', [FarmController::class, 'destroy'])->name('destroy');
    });

    // Coffee inventory routes live in a dedicated web route file. Requiring
    // it here keeps the authenticated web middleware and existing URLs.
    require __DIR__.'/inventory.php';

    // Season workspace routes.
    Route::prefix('season')->name('season.')->middleware('auth')->group(function () {
        Route::get('/', [SeasonController::class, 'index'])->name('index');
        Route::get('/create', [SeasonController::class, 'create'])->name('create');
        Route::post('/', [SeasonController::class, 'store'])->name('store');
        Route::patch('/{season}', [SeasonController::class, 'update'])->name('update');
        Route::delete('/{season}', [SeasonController::class, 'destroy'])->name('destroy');
        Route::get('/{season}', [SeasonController::class, 'show'])->name('show');
    });

    // Bid workspace routes.
    Route::prefix('bid')->name('bid.')->middleware('role:buyer,admin')->group(function () {
        Route::get('/', [BidController::class, 'index'])->name('index');
        Route::get('/confirmation/status', [BidController::class, 'bidStatus'])->name('status');
        Route::post('/store', [BidController::class, 'storeBid'])->name('store');
        Route::get('/{lot}', [BidController::class, 'placeBid'])->name('place');
    });

    // Auction workspace routes. Any authenticated user may browse and
    // watch the exchange; bidding itself is still gated separately by
    // the bid.* routes above (role:buyer,admin). The specific pages
    // (live/my-bids/active-buyers) must be registered before the {lot}
    // wildcard below, or it would swallow them as a lot lookup.
    Route::prefix('auction')->name('auction.')->group(function () {
        Route::get('/', [AuctionController::class, 'index'])->name('index');
        Route::get('/live', [AuctionController::class, 'live'])->name('live');
        Route::get('/my-bids', [AuctionController::class, 'myBids'])->name('mybids');
        Route::get('/active-buyers', [AuctionController::class, 'activeBuyers'])->name('buyers');
        Route::prefix('manage')->name('manage.')->middleware('role:admin')->controller(AuctionManagementController::class)->group(function (): void {
            Route::get('/', fn (Request $request) => redirect()->route('auction.index', $request->query()))->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{auction}', 'show')->name('show');
            Route::post('/{auction}/verify', 'verify')->name('verify');
            Route::post('/{auction}/publish', 'publish')->name('publish');
            Route::post('/{auction}/award', 'award')->name('award');
            Route::post('/{auction}/cancel', 'cancel')->name('cancel');
        });
        Route::post('/{auction}/bids', [\App\Http\Controllers\Bid\BidController::class, 'storeAuctionBid'])->name('bids.store');
        Route::get('/{view}', [AuctionController::class, 'statusView'])
            ->whereIn('view', [
                'draft', 'pending-verification', 'scheduled', 'closing', 'closed', 'pending-award',
                'awarded', 'unsuccessful', 'cancelled', 'completed',
            ])
            ->middleware('role:admin')
            ->name('view');
        Route::get('/{auction}', [AuctionController::class, 'show'])->name('show');
    });

    // Checkout workspace routes. Any authenticated user may buy.
    Route::get('/cart', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::get('/checkout', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
    Route::prefix('checkout')->name('checkout.')->group(function () {
        Route::post('/items', [CheckoutController::class, 'store'])->name('items.store');
        Route::patch('/items/{cartItem}', [CheckoutController::class, 'update'])->name('items.update');
        Route::delete('/items/{cartItem}', [CheckoutController::class, 'destroy'])->name('items.destroy');
        Route::delete('/items', [CheckoutController::class, 'clear'])->name('clear');
        Route::post('/purchase-requests', [CheckoutController::class, 'submitCoffeeRequests'])->name('requests.store');
        Route::post('/confirmation', [CheckoutController::class, 'placeOrder'])->name('placeOrder');
        Route::get('/order-confirmed', [CheckoutController::class, 'orderConfirmed'])->name('orderConfirmed');
    });

    Route::prefix('admin/demo-settlements')->name('admin.demo-settlements.')
        ->middleware('role:admin')
        ->controller(DemoSettlementController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/simulate', 'simulate')->name('simulate');
        });

    // Orders — buyers post requests and sellers post offers open; the
    // other side expresses intent to fulfill them, and the creator
    // confirms exactly one intent to lock in their counterparty.
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::post('/{order}/intents', [OrderController::class, 'storeIntent'])->name('intents.store');
        Route::post('/{order}/intents/{intent}/confirm', [OrderController::class, 'confirmIntent'])->name('intents.confirm');
        Route::delete('/{order}/intents/{intent}', [OrderController::class, 'destroyIntent'])->name('intents.destroy');
        Route::post('/{order}/inspections', [InspectionController::class, 'store'])->name('inspections.store');
        Route::post('/{order}/inspections/{inspection}/acknowledge', [InspectionController::class, 'acknowledge'])->name('inspections.acknowledge');
        Route::post('/{order}/inspections/{inspection}/complete', [InspectionController::class, 'complete'])->name('inspections.complete');
        Route::post('/{order}/withdraw', [OrderController::class, 'withdraw'])->name('withdraw');
        Route::post('/{order}/repost', [OrderController::class, 'repost'])->name('repost');
        Route::patch('/{order}', [OrderController::class, 'update'])->name('update');
        Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy');
    });

    // Purchases — a simple, read-only receipt per checkout for the buyer's
    // own history. Separate from the request/offer Order workflow above.
    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/{userOrder}', [PurchaseController::class, 'show'])->name('show');
        Route::patch('/{userOrder}/cancel', [PurchaseController::class, 'cancel'])->name('cancel');
    });

    // Inspections — the shared list of coffee-quality inspections tied to
    // confirmed orders; requested by the seller, approved by the buyer.
    Route::prefix('inspections')->name('inspections.')->group(function () {
        Route::get('/', [InspectionController::class, 'index'])->name('index');
    });

    // Logistics Intelligence — corridor comparison, freight/landed-cost
    // calculator, and real port congestion telemetry.
    Route::prefix('logistics')->name('logistics.')->group(function () {
        Route::get('/', [LogisticsController::class, 'index'])->name('index');
        Route::get('/providers', [LogisticsController::class, 'providers'])->name('providers');
        Route::post('/providers/search', [LogisticsController::class, 'searchProviders'])->name('providers.search');
        Route::get('/consignment-tracker', [LogisticsController::class, 'consignmentTracker'])->name('consignment-tracker');
        Route::post('/quote-requests', [LogisticsController::class, 'storeQuoteRequest'])->name('quote-requests.store');
        Route::post('/freight-cost-calculator', [LogisticsController::class, 'calculateFreightCost'])->name('freight-cost-calculator.calculate');
    });

    // Escrow — the ledger of held/released order funds. Accounts are
    // created and released automatically when an admin activates shipping
    // on an order — see OrderController::update().
    Route::prefix('escrow')->name('escrow.')->group(function () {
        Route::get('/', [EscrowController::class, 'index'])->name('index');
    });

    // Documentation — the shared knowledge base, visible to every logged-in
    // user; only the uploader may edit or delete their own document.
    Route::prefix('documentation')->name('documentation.')->group(function () {
        Route::get('/', [DocumentationController::class, 'index'])->name('index');
        Route::post('/', [DocumentationController::class, 'store'])->name('store');
        Route::patch('/{documentation}', [DocumentationController::class, 'update'])->name('update');
        Route::delete('/{documentation}', [DocumentationController::class, 'destroy'])->name('destroy');
    });

    // Gallery — shared photo gallery visible to every logged-in user; only
    // admins may upload, edit, or delete images.
    Route::prefix('gallery')->name('gallery.')->group(function () {
        Route::get('/', [GalleryController::class, 'index'])->name('index');
        Route::post('/', [GalleryController::class, 'store'])->name('store');
        Route::patch('/{galleryImage}', [GalleryController::class, 'update'])->name('update');
        Route::delete('/{galleryImage}', [GalleryController::class, 'destroy'])->name('destroy');
    });

    // Business directory — every registered business profile, visible to
    // every logged-in user.
    Route::prefix('businesses')->name('businesses.')->group(function () {
        Route::get('/', [BusinessController::class, 'index'])->name('index');
    });

    // Business members workspace — a dedicated page for managing a
    // business's registered members, filled in directly by the business
    // (like a cooperative registering its member farmers) rather than by
    // invitation. Scoped to the caller's own business by default; admins
    // may target another business via `?business={id}`. Creating,
    // editing, and deleting members is restricted to the business's
    // owner or an admin — enforced in the controller.
    Route::prefix('business')->name('business.')->group(function () {
        Route::get('/members', [BusinessController::class, 'membersPage'])->name('members.index');
        Route::post('/members', [BusinessController::class, 'storeMember'])->name('members.store');
        Route::post('/members/import', [BusinessController::class, 'importMembers'])->name('members.import');
        Route::patch('/members/{businessMember}', [BusinessController::class, 'updateMember'])->name('members.update');
        Route::delete('/members/{businessMember}', [BusinessController::class, 'destroyMember'])->name('members.destroy');
    });

    // Store workspace — every user may register one store, which must be
    // verified by an admin before it can be opened (items added). Once
    // open, item status changes are logged automatically so every item
    // stays traceable.
    Route::prefix('store')->name('store.')->group(function () {
        Route::get('/', [StoreController::class, 'show'])->name('show');
        Route::get('/market', [StoreController::class, 'market'])->name('market');
        // Re-checks the caller's own account password, so it's throttled
        // the same way the real login form is.
        Route::post('/', [StoreController::class, 'save'])->middleware('throttle:6,1')->name('save');
        Route::post('/{store}/verify', [StoreController::class, 'verify'])->name('verify');
        Route::post('/{store}/reject', [StoreController::class, 'reject'])->name('reject');
        Route::post('/items', [StoreController::class, 'storeItem'])->name('items.store');
        Route::post('/items/import', [StoreController::class, 'importItems'])->name('items.import');
        Route::get('/items/{storeItem}', [StoreController::class, 'showItem'])->name('items.show');
        Route::patch('/items/{storeItem}', [StoreController::class, 'updateItem'])->name('items.update');
        Route::patch('/items/{storeItem}/status', [StoreController::class, 'updateItemStatus'])->name('items.status');
        Route::delete('/items/{storeItem}', [StoreController::class, 'destroyItem'])->name('items.destroy');
    });

    // Currencies — every logged-in user may browse them to set their own
    // settlement currency; only admins may create, edit, or delete them.
    Route::prefix('currencies')->name('currencies.')->group(function () {
        Route::get('/', [CurrencyController::class, 'index'])->name('index');
        Route::post('/', [CurrencyController::class, 'store'])->name('store');
        Route::patch('/{currency}', [CurrencyController::class, 'update'])->name('update');
        Route::delete('/{currency}', [CurrencyController::class, 'destroy'])->name('destroy');
    });

    // Notifications — the in-app channel of the notification system.
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::patch('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
    });

    // Marketplace routes.
    Route::prefix('market')->name('market.')->group(function () {
        Route::get('/', [MarketController::class, 'index'])->name('index');
        Route::get('/active', fn () => redirect()->route('market.index'))->name('active');
        Route::get('/auction', [MarketController::class, 'auction'])->name('auction');
        Route::get('/analysis', [MarketController::class, 'analyseMarket'])->name('analysis');
        Route::get('/request', [MarketController::class, 'request'])->name('request');
        Route::get('/compare', [MarketController::class, 'compareCountries'])->name('compare');
        Route::get('/offer', [MarketController::class, 'offers'])->name('offer');
        Route::get('/filter-options', [MarketController::class, 'filterOptions'])->name('filter.options');
        Route::get('/filter', [MarketController::class, 'filter'])->name('filter');
        Route::get('/pricing-sheet', [MarketController::class, 'pricingSheet'])->name('pricing-sheet');
        Route::get('/{market}', [MarketController::class, 'show'])->name('show');
        Route::patch('/{market}', [MarketController::class, 'update'])->name('update');
        Route::delete('/{market}', [MarketController::class, 'destroy'])->name('destroy');
        Route::post('/{market}/images', [MarketController::class, 'storeImages'])->name('images.store');
        Route::delete('/{market}/images/{image}', [MarketController::class, 'destroyImage'])->name('images.destroy');
        Route::post('/{market}/buy', [MarketController::class, 'buy'])->name('buy');
    });

    // Buyer workspace routes.
    Route::prefix('buyer')->name('buyer.')->middleware('auth')->group(function () {
        Route::get('/', [BuyController::class, 'index'])->name('index');
    });

    // Buy — authenticated transaction participants submit and respond to coffee requests.
    Route::prefix('buy')->name('buy.')->middleware('auth')->group(function () {
        Route::get('/', [BuyController::class, 'buyer'])->name('index');
        Route::post('/', [BuyController::class, 'store'])->name('store');
        Route::get('/{marketId}', [BuyController::class, 'show'])->whereNumber('marketId')->name('listing');
    });
    // Legacy clients submit here to respond to a request. Route them into
    // the quote workflow without allowing direct mutation of request status.
    Route::post('/buy/{lotRequest}/respond', [BuyController::class, 'respond'])
        ->middleware('auth')
        ->name('buy.respond');

    // Seller workspace routes.
    Route::prefix('seller')->name('seller.')->middleware('auth')->group(function () {
        Route::get('/', [SellController::class, 'index'])->name('index');
    });

    Route::get('/sell-coffee', [SellController::class, 'sellCoffee'])->name('seller.sell-coffee');

    // Analysis workspace routes.
    Route::prefix('analysis')->name('analysis.')->middleware('role:investor,admin')->group(function () {
        Route::get('/', [AnalysisController::class, 'index'])->name('index');
    });

    // Wallet workspace routes.
    Route::prefix('wallet')->name('wallet.')->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::post('/deposit', [WalletController::class, 'deposit'])->name('deposit');
        Route::post('/transfer', [WalletController::class, 'transfer'])->name('transfer');
        Route::post('/withdraw', [WalletController::class, 'withdraw'])->name('withdraw');
    });

    // Search — market items, plus a signed-in user's search history.
    Route::prefix('search')->name('search.')->group(function () {
        Route::get('/', [SearchController::class, 'index'])->name('index');
        Route::get('/suggest', [SearchController::class, 'suggest'])->name('suggest');
        Route::delete('/history', [SearchController::class, 'clearHistory'])->name('history.clear');
        Route::delete('/history/{log}', [SearchController::class, 'destroy'])->name('history.destroy');
    });

});


