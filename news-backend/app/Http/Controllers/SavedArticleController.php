<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\SavedArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $savedArticles = SavedArticle::where('user_id', $request->user()->id)
            ->with(['article.source', 'article.category', 'article.author'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($savedArticles);
    }

    public function store(Request $request, $articleId): JsonResponse
    {
        $article = Article::findOrFail($articleId);

        $savedArticle = SavedArticle::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'article_id' => $articleId,
            ]
        );

        return response()->json([
            'message' => 'Article saved successfully',
            'saved_article' => $savedArticle->load(['article.source', 'article.category', 'article.author']),
        ], 201);
    }

    public function destroy(Request $request, $articleId): JsonResponse
    {
        $savedArticle = SavedArticle::where('user_id', $request->user()->id)
            ->where('article_id', $articleId)
            ->firstOrFail();

        $savedArticle->delete();

        return response()->json(['message' => 'Article removed from saved']);
    }

    public function check(Request $request, $articleId): JsonResponse
    {
        $isSaved = SavedArticle::where('user_id', $request->user()->id)
            ->where('article_id', $articleId)
            ->exists();

        return response()->json(['is_saved' => $isSaved]);
    }
}

