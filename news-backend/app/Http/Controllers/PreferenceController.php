<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Source;
use App\Models\Author;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $preference = $request->user()->preference;

        if (!$preference) {
            return response()->json([
                'preferred_sources' => [],
                'preferred_categories' => [],
                'preferred_authors' => [],
            ]);
        }

        // Load full details
        $sources = Source::whereIn('id', $preference->preferred_sources ?? [])->get();
        $categories = Category::whereIn('id', $preference->preferred_categories ?? [])->get();
        $authors = Author::whereIn('id', $preference->preferred_authors ?? [])->get();

        return response()->json([
            'preferred_sources' => $sources,
            'preferred_categories' => $categories,
            'preferred_authors' => $authors,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preferred_sources' => 'required|array|min:1',
            'preferred_sources.*' => 'exists:sources,id',
            'preferred_categories' => 'nullable|array',
            'preferred_categories.*' => 'exists:categories,id',
            'preferred_authors' => 'nullable|array',
            'preferred_authors.*' => 'exists:authors,id',
        ], [
            'preferred_sources.required' => 'Please select at least one news source.',
            'preferred_sources.min' => 'Please select at least one news source.',
        ]);

        $preference = $request->user()->preference()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'preferred_sources' => $validated['preferred_sources'] ?? [],
                'preferred_categories' => $validated['preferred_categories'] ?? [],
                'preferred_authors' => $validated['preferred_authors'] ?? [],
            ]
        );

        return response()->json([
            'message' => 'Preferences updated successfully',
            'preference' => $preference,
        ]);
    }

    public function getAvailableOptions(Request $request): JsonResponse
    {
        // Show ALL sources, not just active ones - users can enable/disable them
        $sources = Source::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $authors = Author::orderBy('name')->get();

        return response()->json([
            'sources' => $sources,
            'categories' => $categories,
            'authors' => $authors,
        ]);
    }
}

