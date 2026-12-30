<?php

use App\Http\Controllers\Panou\AdminController;
use App\Http\Controllers\Panou\AuthController;
use App\Http\Controllers\Panou\CatalogController;
use App\Http\Controllers\Panou\DashboardController;
use App\Http\Controllers\Panou\EstimateController;
use App\Http\Controllers\Panou\KbController;
use App\Http\Controllers\Panou\LeadController;
use App\Http\Controllers\Panou\UpdateController;
use Illuminate\Support\Facades\Route;

// Panoul de administrare. Fiecare rută verifică pe server autentificarea, MFA și permisiunea rolului.
Route::prefix('panou')->name('panou.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('autentificare', [AuthController::class, 'showLogin'])->name('login');
        Route::post('autentificare', [AuthController::class, 'login'])->middleware('throttle:autentificare')->name('login.store');
        Route::get('cod', [AuthController::class, 'showChallenge'])->name('mfa.challenge');
        Route::post('cod', [AuthController::class, 'challenge'])->middleware('throttle:mfa')->name('mfa.challenge.store');
    });

    Route::middleware(['auth', 'panou'])->group(function () {
        Route::post('iesire', [AuthController::class, 'logout'])->name('logout');
        Route::get('mfa/activare', [AuthController::class, 'showSetup'])->name('mfa.setup');
        Route::post('mfa/activare', [AuthController::class, 'setup'])->middleware('throttle:mfa')->name('mfa.setup.store');
        Route::get('mfa/confirmare', [AuthController::class, 'showConfirm'])->name('mfa.confirm');
        Route::post('mfa/confirmare', [AuthController::class, 'confirm'])->middleware('throttle:mfa')->name('mfa.confirm.store');

        Route::get('/', DashboardController::class)->middleware('can.do:panou.view')->name('home');

        Route::get('cereri', [LeadController::class, 'index'])->middleware('can.do:leads.view')->name('leads.index');
        Route::get('cereri/export', [LeadController::class, 'export'])->middleware(['can.do:leads.export', 'mfa.fresh'])->name('leads.export');
        Route::get('cereri/{lead}', [LeadController::class, 'show'])->middleware('can.do:leads.view')->name('leads.show');
        Route::patch('cereri/{lead}', [LeadController::class, 'update'])->middleware('can.do:leads.update')->name('leads.update');
        Route::post('cereri/{lead}/nota', [LeadController::class, 'note'])->middleware('can.do:leads.note')->name('leads.note');
        Route::delete('cereri/{lead}/date-personale', [LeadController::class, 'anonymize'])->middleware(['can.do:leads.delete', 'mfa.fresh'])->name('leads.anonymize');

        Route::get('estimari', [EstimateController::class, 'index'])->middleware('can.do:estimates.view')->name('estimates.index');
        Route::get('estimari/noua', [EstimateController::class, 'create'])->middleware('can.do:estimates.create')->name('estimates.create');
        Route::post('estimari', [EstimateController::class, 'store'])->middleware('can.do:estimates.create')->name('estimates.store');
        Route::get('estimari/{estimate}', [EstimateController::class, 'show'])->middleware('can.do:estimates.view')->name('estimates.show');
        Route::get('estimari/{estimate}/pdf', [EstimateController::class, 'pdf'])->middleware('can.do:estimates.view')->name('estimates.pdf');
        Route::post('estimari/{estimate}/trimite', [EstimateController::class, 'send'])->middleware('can.do:estimates.send')->name('estimates.send');

        Route::get('catalog', [CatalogController::class, 'products'])->middleware('can.do:catalog.view')->name('products.index');
        Route::get('catalog/produse/{product}', [CatalogController::class, 'editProduct'])->middleware('can.do:catalog.view')->name('products.edit');
        Route::put('catalog/produse/{product}', [CatalogController::class, 'updateProduct'])->middleware('can.do:catalog.edit')->name('products.update');
        Route::get('catalog/colectii', [CatalogController::class, 'collections'])->middleware('can.do:catalog.view')->name('collections.index');
        Route::get('catalog/colectii/{collection}', [CatalogController::class, 'editCollection'])->middleware('can.do:catalog.view')->name('collections.edit');
        Route::put('catalog/colectii/{collection}', [CatalogController::class, 'updateCollection'])->middleware('can.do:catalog.edit')->name('collections.update');
        Route::get('continut', [CatalogController::class, 'pages'])->middleware('can.do:content.view')->name('pages.index');
        Route::get('continut/{page}', [CatalogController::class, 'editPage'])->middleware('can.do:content.view')->name('pages.edit');
        Route::put('continut/{page}', [CatalogController::class, 'updatePage'])->middleware('can.do:content.edit')->name('pages.update');
        Route::post('versiuni/{revision}/restaureaza', [CatalogController::class, 'restore'])->middleware('can.do:content.edit,catalog.edit')->name('revisions.restore');
        Route::get('traduceri', [CatalogController::class, 'translations'])->middleware('can.do:translations.edit')->name('translations.index');

        Route::get('media', [AdminController::class, 'media'])->middleware('can.do:media.view')->name('media.index');
        Route::post('media', [AdminController::class, 'mediaUpload'])->middleware('can.do:media.edit')->name('media.upload');
        Route::put('media/{media}', [AdminController::class, 'mediaUpdate'])->middleware('can.do:media.edit')->name('media.update');

        Route::get('tarife', [AdminController::class, 'tariffs'])->middleware('can.do:tariffs.view')->name('tariffs.index');
        Route::post('tarife', [AdminController::class, 'tariffStore'])->middleware('can.do:tariffs.edit')->name('tariffs.store');
        Route::post('tarife/{tariff}/activeaza', [AdminController::class, 'tariffActivate'])->middleware(['can.do:tariffs.edit', 'mfa.fresh'])->name('tariffs.activate');

        Route::get('showroom', [AdminController::class, 'showroom'])->middleware('can.do:showroom.edit')->name('showroom.edit');
        Route::put('showroom', [AdminController::class, 'showroomUpdate'])->middleware('can.do:showroom.edit')->name('showroom.update');
        Route::get('campanii', [AdminController::class, 'campaigns'])->middleware('can.do:campaigns.edit')->name('campaigns.index');
        Route::put('campanii/{campaign}', [AdminController::class, 'campaignUpdate'])->middleware('can.do:campaigns.edit')->name('campaigns.update');

        Route::get('asistent', [KbController::class, 'index'])->middleware('can.do:kb.view')->name('kb.index');
        Route::get('asistent/intrebari', [KbController::class, 'questions'])->middleware('can.do:kb.view')->name('kb.questions');
        Route::post('asistent/intrebari/{question}', [KbController::class, 'questionUpdate'])->middleware('can.do:kb.edit')->name('kb.questions.update');
        Route::post('asistent/sincronizare', [KbController::class, 'sync'])->middleware('can.do:kb.edit')->name('kb.sync');
        Route::get('asistent/document/{doc?}', [KbController::class, 'edit'])->middleware('can.do:kb.view')->name('kb.edit');
        Route::post('asistent/document/{doc?}', [KbController::class, 'save'])->middleware('can.do:kb.edit')->name('kb.save');
        Route::post('asistent/document/{doc}/stare', [KbController::class, 'status'])->middleware('can.do:kb.approve')->name('kb.status');

        Route::get('seo', [AdminController::class, 'seo'])->middleware('can.do:seo.view')->name('seo.index');
        Route::get('seo/export', [AdminController::class, 'seoExport'])->middleware('can.do:seo.view')->name('seo.export');
        Route::post('seo/import', [AdminController::class, 'seoImport'])->middleware('can.do:seo.edit')->name('seo.import');
        Route::post('seo/redirectionari', [AdminController::class, 'redirectStore'])->middleware('can.do:seo.edit')->name('redirects.store');
        Route::delete('seo/redirectionari/{redirect}', [AdminController::class, 'redirectDestroy'])->middleware('can.do:seo.edit')->name('redirects.destroy');

        Route::get('notificari', [AdminController::class, 'outbox'])->middleware('can.do:notifications.view')->name('outbox.index');
        Route::post('notificari/{row}/retrimite', [AdminController::class, 'outboxRetry'])->middleware('can.do:notifications.retry')->name('outbox.retry');

        Route::get('utilizatori', [AdminController::class, 'users'])->middleware(['can.do:users.manage', 'mfa.fresh'])->name('users.index');
        Route::post('utilizatori', [AdminController::class, 'userStore'])->middleware(['can.do:users.manage', 'mfa.fresh'])->name('users.store');
        Route::put('utilizatori/{user}', [AdminController::class, 'userUpdate'])->middleware(['can.do:users.manage', 'mfa.fresh'])->name('users.update');

        Route::get('securitate', [AdminController::class, 'security'])->middleware('can.do:security.view')->name('security.index');
        Route::get('jurnal', [AdminController::class, 'audit'])->middleware('can.do:audit.view')->name('audit.index');

        Route::get('actualizari', [UpdateController::class, 'index'])->middleware(['can.do:updates.manage', 'mfa.fresh'])->name('updates.index');
        Route::post('actualizari/verifica', [UpdateController::class, 'verify'])->middleware(['can.do:updates.manage', 'mfa.fresh'])->name('updates.verify');
        Route::post('actualizari/aplica', [UpdateController::class, 'apply'])->middleware(['can.do:updates.manage', 'mfa.fresh'])->name('updates.apply');
        Route::post('actualizari/revenire', [UpdateController::class, 'rollback'])->middleware(['can.do:updates.manage', 'mfa.fresh'])->name('updates.rollback');
    });
});
