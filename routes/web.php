<?php

use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\MangaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReaderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/manga', [CatalogController::class, 'index'])->name('catalog');
Route::get('/popular', [CatalogController::class, 'popular'])->name('popular');
Route::get('/genres', [CatalogController::class, 'genres'])->name('genres.index');
Route::get('/genres/{slug}', [CatalogController::class, 'genre'])->name('genres.show');

Route::get('/manga/{slug}', [MangaController::class, 'show'])->name('manga.show');
Route::get('/manga/{slug}/chapter/{number}', [ReaderController::class, 'show'])
    ->where('number', '[0-9]{1,6}(\.[0-9]{1,2})?')
    ->name('reader');

Route::view('/bookmarks', 'pages.bookmarks')->name('bookmarks');
Route::view('/premium', 'pages.premium')->name('premium');
Route::view('/help', 'pages.help')->name('help');
Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/privacy', 'pages.privacy')->name('privacy');

Route::get('/community', [CommunityController::class, 'index'])->name('community');

Route::middleware('auth')->group(function () {
    Route::middleware('throttle:community')->group(function () {
        Route::post('/community/posts', [CommunityController::class, 'store'])->name('community.store');
        Route::post('/community/posts/{post}/comments', [CommunityController::class, 'comment'])->name('community.comment');
        Route::post('/community/posts/{post}/like', [CommunityController::class, 'like'])->name('community.like');
        Route::post('/community/posts/{post}/save', [CommunityController::class, 'save'])->name('community.save');
    });
    Route::delete('/community/posts/{post}', [CommunityController::class, 'destroy'])->name('community.destroy');
    Route::delete('/community/comments/{comment}', [CommunityController::class, 'destroyComment'])->name('community.comment.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:login');

    Route::get('/admin/login', [AdminLoginController::class, 'show'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'login'])->middleware('throttle:login');
});

/*
|--------------------------------------------------------------------------
| Old static-prototype URLs (index.html, manga-detail.html?id=orv, ...)
|--------------------------------------------------------------------------
*/

Route::get('/{page}.html', LegacyRedirectController::class)
    ->where('page', 'index|manga-list|popular|genre|manga-detail|reader|login|profile|bookmark|premium|community');
