<?php

use App\Http\Controllers\OjsAccountAdminController as Ojs;
use App\Http\Controllers\OjsReviewerAckController as Reviewers;
use App\Services\OjsOperator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/ojs-users');
Route::view('/login', 'login')->name('login');
Route::post('/login', function (Request $r) {
    $credentials = $r->validate(['username' => 'required|string|max:255', 'password' => 'required|string|max:255']);
    try {
        $valid = app(OjsOperator::class)->login($r, $credentials);
    } catch (Throwable) {
        return response('Periksa konfigurasi dan koneksi OJS.', 503);
    } if (! $valid) {
        return back()->withErrors(['email' => 'Akses ditolak.']);
    }
    $r->session()->regenerate();

    return redirect('/admin/ojs-users');
})->middleware('throttle:5,1');
Route::post('/logout', function (Request $r) {

    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth');

// Gate memeriksa peran OJS pada setiap akses, termasuk sesi yang sudah aktif.
Route::middleware(['auth', 'can:manage-ojs', 'cache.headers:no_store;private'])->prefix('admin/ojs-users')->group(function () {
    Route::get('/', [Ojs::class, 'index'])->middleware('throttle:60,1');
    Route::post('/{id}/{action}', [Ojs::class, 'change'])->whereNumber('id')->whereIn('action', ['reset', 'status'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'can:manage-ojs', 'cache.headers:no_store;private'])
    ->prefix('admin/ojs-reviewers')->name('admin.ojs-reviewers.')->group(function () {
        Route::get('/', [Reviewers::class, 'index'])->middleware('throttle:60,1,reviewer-list')->name('index');
        Route::match(['get', 'post'], '/{reviewId}/preview', [Reviewers::class, 'preview'])
            ->where('reviewId', '[1-9][0-9]{0,18}')->middleware('throttle:90,1,reviewer-preview')->name('preview');
        Route::post('/{reviewId}/send', [Reviewers::class, 'send'])
            ->where('reviewId', '[1-9][0-9]{0,18}')->middleware('throttle:10,1,reviewer-send')->name('send');
        Route::post('/test-smtp', [Reviewers::class, 'testSmtp'])->middleware('throttle:3,1,reviewer-smtp-test')->name('test-smtp');
    });
