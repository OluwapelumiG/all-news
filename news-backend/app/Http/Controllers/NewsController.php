<?php

namespace App\Http\Controllers;

use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function __construct(
        private NewsService $newsService
    ) {
    }

    /**
     * Fetch and store articles from all news APIs
     */
    public function fetch(Request $request): JsonResponse
    {
        try {
            $params = [];
            
            // Get days parameter from request body (default to 1 day)
            $days = $request->input('days', 1);
            $params['from'] = now()->subDays($days)->toDateString();
            $params['to'] = now()->toDateString();

            // Optional: filter by keywords or category
            if ($request->has('keywords')) {
                $params['keywords'] = $request->input('keywords');
            }

            if ($request->has('category')) {
                $params['category'] = $request->input('category');
            }

            // Optional: exclude specific services (e.g., ['guardian'] to skip Guardian)
            if ($request->has('exclude')) {
                $exclude = $request->input('exclude');
                $params['exclude'] = is_array($exclude) ? $exclude : [$exclude];
            }

            $saved = $this->newsService->scrapeAll($params);

            return response()->json([
                'message' => 'News articles fetched successfully',
                'articles_saved' => $saved,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch news articles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

