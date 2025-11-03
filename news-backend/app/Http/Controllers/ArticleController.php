<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\SavedArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Article::with(['source', 'category', 'author']);

        // Search by keyword
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category)
                  ->orWhere('id', $request->category);
            });
        }

        // Filter by source
        if ($request->has('source')) {
            $query->whereHas('source', function ($q) use ($request) {
                $q->where('slug', $request->source)
                  ->orWhere('id', $request->source);
            });
        }

        // Filter by date
        if ($request->has('from')) {
            $query->where('published_at', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->where('published_at', '<=', $request->to);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'published_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 20);
        $articles = $query->paginate($perPage);

        // Add saved status if user is authenticated
        if ($request->user()) {
            $savedIds = SavedArticle::where('user_id', $request->user()->id)
                ->pluck('article_id')
                ->toArray();

            $articles->getCollection()->transform(function ($article) use ($savedIds) {
                $article->is_saved = in_array($article->id, $savedIds);
                return $article;
            });
        }

        return response()->json($articles);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $article = Article::with(['source', 'category', 'author'])->findOrFail($id);

        if ($request->user()) {
            $article->is_saved = SavedArticle::where('user_id', $request->user()->id)
                ->where('article_id', $id)
                ->exists();
        }

        return response()->json($article);
    }

    public function personalizedFeed(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $preference = $user->preference;

        // If no preferences set, return empty results
        if (!$preference || empty($preference->preferred_sources)) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $request->get('per_page', 20),
                'total' => 0,
                'from' => null,
                'to' => null,
            ]);
        }

        $query = Article::with(['source', 'category', 'author']);

        // Filter by preferred sources (required)
        $query->whereIn('source_id', $preference->preferred_sources);

        // Filter by preferred categories (optional - only if set)
        if (!empty($preference->preferred_categories)) {
            $query->whereIn('category_id', $preference->preferred_categories);
        }

        // Filter by preferred authors (optional - only if set)
        if (!empty($preference->preferred_authors)) {
            $query->whereIn('author_id', $preference->preferred_authors);
        }

        $query->orderBy('published_at', 'desc');

        $perPage = $request->get('per_page', 20);
        $articles = $query->paginate($perPage);

        // Add saved status
        $savedIds = SavedArticle::where('user_id', $user->id)
            ->pluck('article_id')
            ->toArray();

        $articles->getCollection()->transform(function ($article) use ($savedIds) {
            $article->is_saved = in_array($article->id, $savedIds);
            return $article;
        });

        return response()->json($articles);
    }
}

