<?php

use App\Http\Controllers\AdminCommentController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ContentController::class, 'home'])->name('home');
Route::get('/articles', [ContentController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [ContentController::class, 'show'])->name('articles.show');
Route::post('/articles/{slug}/comments', [CommentController::class, 'store'])->name('comments.store');
Route::get('/glossary', [ContentController::class, 'glossary'])->name('glossary.index');
Route::get('/corrections', [ContentController::class, 'corrections'])->name('corrections.index');
Route::get('/about', [ContentController::class, 'about'])->name('about');
Route::get('/privacy', [ContentController::class, 'privacy'])->name('privacy');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminCommentController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminCommentController::class, 'login'])->name('login.submit');

    Route::middleware('admin.auth')->group(function (): void {
        Route::post('/logout', [AdminCommentController::class, 'logout'])->name('logout');
        Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::post('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::post('/comments/{comment}/hide', [AdminCommentController::class, 'hide'])->name('comments.hide');
        Route::post('/comments/{comment}/reply', [AdminCommentController::class, 'reply'])->name('comments.reply');
        Route::delete('/comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');

        Route::get('/corrections', [AdminCommentController::class, 'correctionsIndex'])->name('corrections.index');
        Route::post('/corrections', [AdminCommentController::class, 'storeCorrection'])->name('corrections.store');
        Route::put('/corrections/{correction}', [AdminCommentController::class, 'updateCorrection'])->name('corrections.update');

        Route::get('/views', [AdminCommentController::class, 'viewsIndex'])->name('views.index');
        Route::get('/export', [AdminCommentController::class, 'export'])->name('export');
    });
});
