<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\SavedArticleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/articles/{id}', [ArticleController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Personalized feed
    Route::get('/feed', [ArticleController::class, 'personalizedFeed']);
    
    // News fetching
    Route::post('/news/fetch', [NewsController::class, 'fetch']);
    
    // Preferences
    Route::get('/preferences', [PreferenceController::class, 'show']);
    Route::put('/preferences', [PreferenceController::class, 'update']);
    Route::get('/preferences/options', [PreferenceController::class, 'getAvailableOptions']);
    
    // Saved articles
    Route::get('/saved-articles', [SavedArticleController::class, 'index']);
    Route::post('/saved-articles/{articleId}', [SavedArticleController::class, 'store']);
    Route::delete('/saved-articles/{articleId}', [SavedArticleController::class, 'destroy']);
    Route::get('/saved-articles/{articleId}/check', [SavedArticleController::class, 'check']);
});
