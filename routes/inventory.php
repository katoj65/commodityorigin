<?php

use App\Http\Controllers\Batch\BatchController;
use App\Http\Controllers\Farm\FarmController;
use App\Http\Controllers\FarmCollection\FarmCollectionController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Lot\LotController;
use App\Http\Controllers\Store\StoreController;
use Illuminate\Support\Facades\Route;

// Farm collection records are part of coffee inventory operations.
Route::prefix('farm')->name('farm.')->group(function () {
    Route::get('/{farm}/collections/{collection}', [FarmCollectionController::class, 'showForFarm'])->name('collections.activity-show');
    Route::post('/{farm}/collections', [FarmController::class, 'storeCollection'])->name('collections.store');
    Route::post('/{farm}/collections/import', [FarmController::class, 'importCollections'])->name('collections.import');
    Route::patch('/{farm}/collections/{collection}', [FarmController::class, 'updateCollection'])->name('collections.update');
    Route::delete('/{farm}/collections/{collection}', [FarmController::class, 'destroyCollection'])->name('collections.destroy');
});

// Farm collection detail and activity routes.
Route::prefix('inventory/farm-collections')->name('farm-collection.')->group(function () {
    Route::get('/', [FarmCollectionController::class, 'index'])->name('index');
    Route::get('/find-by-code', [FarmCollectionController::class, 'findByCode'])->name('find-by-code');
    Route::get('/{collection}', [FarmCollectionController::class, 'show'])->name('show');
    Route::post('/{collection}/activities', [FarmCollectionController::class, 'storeActivity'])->name('activities.store');
    Route::delete('/{collection}/activities/{activity}', [FarmCollectionController::class, 'destroyActivity'])->name('activities.destroy');
});

// Lot requests and lot workspace routes.
Route::prefix('lot')->name('lot.')->middleware('role:admin,seller,buyer_seller')->group(function () {
    Route::get('/', [LotController::class, 'index'])->name('index');
    Route::get('/create', [LotController::class, 'create'])->name('create');
    Route::post('/request', [LotController::class, 'storeLotRequest'])->name('request.store')->middleware('role:admin');
    Route::get('/requests', [LotController::class, 'lotRequestIndex'])->name('requests.index')->middleware('role:admin');
    Route::get('/request/{lotRequest}', [LotController::class, 'showLotRequest'])->name('request.show')->middleware('role:admin');
    Route::put('/request/{lotRequest}', [LotController::class, 'updateLotRequest'])->name('request.update')->middleware('role:admin');
    Route::delete('/request/{lotRequest}', [LotController::class, 'destroyLotRequest'])->name('request.destroy')->middleware('role:admin');
});

// Lot create/view/publish/attach-batch: ownership is enforced by LotPolicy.
Route::prefix('lot')->name('lot.')->group(function () {
    Route::post('/', [LotController::class, 'store'])->name('store');
    Route::get('/{lot}/traceability', [LotController::class, 'lotTraceability'])->name('traceability');
    Route::get('/{lot}/qr-code', [LotController::class, 'downloadQr'])->name('qr.download');
    Route::get('/{lot}', [LotController::class, 'show'])->name('show');
    Route::patch('/{lot}', [LotController::class, 'update'])->name('update');
    Route::delete('/{lot}', [LotController::class, 'destroy'])->name('destroy');
    Route::post('/{lot}/publish', [LotController::class, 'publish'])->name('publish');
    Route::delete('/{lot}/publish', [LotController::class, 'unpublish'])->name('unpublish');
    Route::post('/{lot}/images', [LotController::class, 'storeImages'])->name('images.store');
    Route::delete('/{lot}/images/{image}', [LotController::class, 'destroyImage'])->name('images.destroy');
    Route::post('/{lot}/batches', [LotController::class, 'attachBatch'])->name('batches.store');
    Route::delete('/{lot}/batches/{batch}', [LotController::class, 'detachBatch'])->name('batches.destroy');
    Route::post('/{lot}/activities', [LotController::class, 'storeActivity'])->name('activities.store');
    Route::delete('/{lot}/activities/{activity}', [LotController::class, 'destroyActivity'])->name('activities.destroy');
    Route::post('/{lot}/sustainability-verifications', [LotController::class, 'storeSustainabilityVerification'])->name('sustainability-verifications.store');
    Route::delete('/{lot}/sustainability-verifications/{sustainabilityVerification}', [LotController::class, 'destroySustainabilityVerification'])->name('sustainability-verifications.destroy');
});

// Creating a lot from a batch keeps the existing authenticated web behavior.
Route::prefix('batch')->name('batch.')->middleware('auth')->group(function () {
    Route::get('/{batch}/create-lot', [LotController::class, 'createLot'])->name('create-lot');
    Route::post('/{batch}/create-lot', [LotController::class, 'storeFromBatch'])->name('store-lot');
});

// Batch ownership is enforced by BatchPolicy.
Route::prefix('batch')->name('batch.')->group(function () {
    Route::get('/', [BatchController::class, 'index'])->name('index');
    Route::get('/create', [BatchController::class, 'create'])->name('create');
    Route::post('/', [BatchController::class, 'store'])->name('store');
    Route::get('/find-by-number', [BatchController::class, 'findByNumber'])->name('find-by-number');
    Route::patch('/{batch}', [BatchController::class, 'update'])->name('update');
    Route::delete('/{batch}', [BatchController::class, 'destroy'])->name('destroy');
    Route::get('/{batch}', [BatchController::class, 'show'])->name('show');
    Route::post('/{batch}/farm-collections', [BatchController::class, 'attachFarmCollection'])->name('farm-collections.store');
    Route::post('/{batch}/storage', [BatchController::class, 'storeStorage'])->name('storage.store');
    Route::post('/{batch}/activities', [BatchController::class, 'storeActivity'])->name('activities.store');
    Route::delete('/{batch}/activities/{activity}', [BatchController::class, 'destroyActivity'])->name('activities.destroy');
});

// Inventory landing page and inventory views.
Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::post('/verify-code', [InventoryController::class, 'verifyActivationCode'])->middleware('throttle:6,1')->name('verify-code');
    Route::post('/farm-collections/{farm}', [FarmController::class, 'storeCollection'])->name('collections.store');
    Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
    Route::post('/lots', [LotController::class, 'store'])->name('lots.store');
    Route::get('/batches', [StoreController::class, 'batches'])->name('batches');
    Route::get('/lots', [StoreController::class, 'lots'])->name('lots');
    Route::get('/tokenised', [StoreController::class, 'tokenised'])->name('tokenised');
});
