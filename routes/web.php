<?php

use App\Http\Controllers\Site\AssistantController;
use App\Http\Controllers\Site\CatalogController;
use App\Http\Controllers\Site\ConfiguratorController;
use App\Http\Controllers\Site\ContentController;
use App\Http\Controllers\Site\LeadController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/panou.php';

Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('sitemap.xml', [SeoController::class, 'index'])->name('sitemap');
Route::get('sitemap-{type}-{locale}.xml', [SeoController::class, 'section'])->where(['type' => '[a-z]+', 'locale' => '[a-z]{2}']);
// Compatibilitate cu sitemap-urile anterioare (WordPress): redirecționare directă către indexul nou.
Route::get('wp-sitemap.xml', fn () => redirect('/sitemap.xml', 301));
Route::get('wp-sitemap-{any}.xml', fn () => redirect('/sitemap.xml', 301))->where('any', '.*');
Route::get('sitemap_index.xml', fn () => redirect('/sitemap.xml', 301));
Route::get('wp-content/uploads/{path}', [ContentController::class, 'legacyUpload'])->where('path', '.*');

Route::get('estimare/{estimate:uuid}/pdf', [ConfiguratorController::class, 'pdf'])->middleware('signed')->name('estimate.pdf');

// Limbile cu prefix se înregistrează înaintea românei, a cărei rută generală ar prinde altfel și «hu/…», «en/…».
foreach (array_reverse(array_keys(config('edoors.locales'))) as $locale) {
    $prefix = $locale === config('edoors.default_locale') ? '' : $locale;
    Route::prefix($prefix)->name($locale.'.')->middleware('locale:'.$locale)->group(function () {
        Route::post('cereri', [LeadController::class, 'store'])->middleware('throttle:cereri')->name('lead.store');
        Route::post('reapelare', [LeadController::class, 'callback'])->middleware('throttle:cereri')->name('lead.callback');
        Route::post('configurator/calcul', [ConfiguratorController::class, 'quote'])->middleware('throttle:estimari')->name('config.quote');
        Route::post('configurator/estimare', [ConfiguratorController::class, 'estimate'])->middleware('throttle:estimari')->name('config.estimate');
        Route::post('configurator/estimare/{estimate:uuid}/trimite', [ConfiguratorController::class, 'send'])->middleware('throttle:cereri')->name('config.send');
        Route::post('asistent/mesaj', [AssistantController::class, 'message'])->middleware('throttle:asistent')->name('assistant.message');
        Route::post('asistent/transfer', [AssistantController::class, 'transfer'])->middleware('throttle:cereri')->name('assistant.transfer');
        Route::post('asistent/feedback', [AssistantController::class, 'feedback'])->middleware('throttle:asistent')->name('assistant.feedback');
        Route::get('compara', [CatalogController::class, 'compare'])->name('compare');
        Route::get('favorite', [CatalogController::class, 'favorites'])->name('favorites');
        Route::get('catalog/carduri', [CatalogController::class, 'cards'])->name('cards');
        Route::get('{path?}', [ContentController::class, 'show'])->where('path', '^(?!panou|up$|install).*')->name('content');
    });
}
