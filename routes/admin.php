<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\ChapterPageController;
use App\Http\Controllers\Admin\CommunityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GenreController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\MangaController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Loaded with the "web" + "staff" middleware and the /admin prefix (bootstrap/app.php).
| Finer permissions are enforced inside the controllers with policies / gates.
*/

Route::get('/', DashboardController::class)->name('dashboard');

// Manga
Route::get('manga/trash', [MangaController::class, 'trash'])->name('manga.trash');
Route::post('manga/{id}/restore', [MangaController::class, 'restore'])->whereNumber('id')->name('manga.restore');
Route::delete('manga/{id}/force', [MangaController::class, 'forceDelete'])->whereNumber('id')->name('manga.force-delete');
Route::resource('manga', MangaController::class)->parameters(['manga' => 'manga']);

// Chapters (nested under manga for listing/creating, shallow for the rest)
Route::get('chapters', [ChapterController::class, 'overview'])->name('chapters.overview');
Route::resource('manga.chapters', ChapterController::class)->shallow()->except('show');
Route::post('chapters/{chapter}/publish', [ChapterController::class, 'publish'])->name('chapters.publish');
Route::post('chapters/{chapter}/pages', [ChapterPageController::class, 'store'])->name('chapters.pages.store');
Route::put('chapters/{chapter}/pages/order', [ChapterPageController::class, 'reorder'])->name('chapters.pages.reorder');
Route::delete('pages/{page}', [ChapterPageController::class, 'destroy'])->name('pages.destroy');

// Genres
Route::resource('genres', GenreController::class);

// Homepage content
Route::get('homepage', [HomepageController::class, 'index'])->name('homepage.index');
Route::post('homepage/items', [HomepageController::class, 'store'])->name('homepage.items.store');
Route::put('homepage/items/order', [HomepageController::class, 'reorder'])->name('homepage.items.reorder');
Route::patch('homepage/items/{item}', [HomepageController::class, 'update'])->name('homepage.items.update');
Route::delete('homepage/items/{item}', [HomepageController::class, 'destroy'])->name('homepage.items.destroy');
Route::put('homepage/settings', [HomepageController::class, 'settings'])->name('homepage.settings');

// Community moderation
Route::get('community', [CommunityController::class, 'index'])->name('community.index');
Route::get('community/posts/{post}', [CommunityController::class, 'show'])->name('community.show');
Route::patch('community/posts/{post}', [CommunityController::class, 'update'])->name('community.update');
Route::delete('community/posts/{post}', [CommunityController::class, 'destroy'])->name('community.destroy');
Route::patch('community/comments/{comment}', [CommunityController::class, 'updateComment'])->name('community.comments.update');
Route::delete('community/comments/{comment}', [CommunityController::class, 'destroyComment'])->name('community.comments.destroy');

// Users
Route::get('users', [UserController::class, 'index'])->name('users.index');
Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->middleware('super')->name('users.role');

// Site settings (Super Admin only)
Route::middleware('super')->group(function () {
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
});

// Activity log and own account
Route::get('activity', ActivityLogController::class)->name('activity');
Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
Route::put('account', [AccountController::class, 'update'])->name('account.update');
Route::put('account/password', [AccountController::class, 'password'])->name('account.password');
