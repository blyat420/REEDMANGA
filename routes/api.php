<?php

use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\GenreController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\MangaController;
use Illuminate\Support\Facades\Route;

/*
| Public, read-only API (prefix /api/v1). Only published manga and published
| chapters are ever returned; drafts and trashed records answer 404.
*/

Route::get('/home', HomeController::class)->name('home');

Route::get('/manga', [MangaController::class, 'index'])->name('manga.index');
Route::get('/manga/{slug}', [MangaController::class, 'show'])->name('manga.show');
Route::get('/manga/{slug}/chapters', [ChapterController::class, 'index'])->name('chapters.index');
Route::get('/manga/{slug}/chapters/{number}', [ChapterController::class, 'show'])
    ->where('number', '[0-9]{1,6}(\.[0-9]{1,2})?')
    ->name('chapters.show');

Route::get('/genres', [GenreController::class, 'index'])->name('genres.index');
Route::get('/genres/{slug}/manga', [GenreController::class, 'manga'])->name('genres.manga');
