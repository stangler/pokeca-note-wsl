<?php

use App\Http\Controllers\ContentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ContentController::class, 'home'])->name('home');
Route::get('/articles', [ContentController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [ContentController::class, 'show'])->name('articles.show');
Route::get('/glossary', [ContentController::class, 'glossary'])->name('glossary.index');
Route::get('/about', [ContentController::class, 'about'])->name('about');
Route::get('/privacy', [ContentController::class, 'privacy'])->name('privacy');
