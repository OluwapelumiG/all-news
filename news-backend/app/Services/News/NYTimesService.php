<?php

namespace App\Services\News;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class NYTimesService implements NewsServiceInterface
{
    private Client $client;
    private string $apiKey;
    private string $baseUrl = 'https://api.nytimes.com/svc';

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = config('services.nytimes.key', '');
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            if (empty($this->apiKey)) {
                Log::warning('NYTimes API key not configured');
                return [];
            }

            // Use Top Stories API (which is enabled) instead of Article Search
            // Top Stories API endpoint: /topstories/v2/{section}.json
            // Available sections: home, world, national, politics, business, technology, science, health, sports, arts, etc.
            
            $allArticles = [];
            
            // Fetch from multiple sections to get diverse content
            $sections = $params['sections'] ?? ['home', 'world', 'technology', 'science', 'business', 'sports'];
            
            foreach ($sections as $section) {
                try {
                    $endpoint = "topstories/v2/{$section}.json";
                    
                    Log::info('NYTimes API Request', [
                        'endpoint' => $endpoint,
                        'section' => $section,
                    ]);

                    $response = $this->client->get("{$this->baseUrl}/{$endpoint}", [
                        'query' => [
                            'api-key' => $this->apiKey,
                        ],
                    ]);

                    $body = $response->getBody()->getContents();
                    $data = json_decode($body, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        Log::warning('NYTimes API JSON Parse Error', [
                            'section' => $section,
                            'error' => json_last_error_msg(),
                        ]);
                        continue;
                    }

                    if (isset($data['status']) && $data['status'] !== 'OK') {
                        Log::warning('NYTimes API Error', [
                            'section' => $section,
                            'status' => $data['status'] ?? 'UNKNOWN',
                        ]);
                        continue;
                    }

                    $results = $data['results'] ?? [];
                    Log::info('NYTimes API Success', [
                        'section' => $section,
                        'articles_found' => count($results),
                    ]);

                    $allArticles = array_merge($allArticles, $results);
                } catch (\Exception $sectionError) {
                    Log::warning('NYTimes Section Error', [
                        'section' => $section,
                        'error' => $sectionError->getMessage(),
                    ]);
                    continue;
                }
            }

            // Remove duplicates by URL
            $uniqueArticles = [];
            $seenUrls = [];
            foreach ($allArticles as $article) {
                $url = $article['url'] ?? null;
                if ($url && !isset($seenUrls[$url])) {
                    $seenUrls[$url] = true;
                    $uniqueArticles[] = $article;
                }
            }

            Log::info('NYTimes Total Articles', [
                'total_fetched' => count($allArticles),
                'unique' => count($uniqueArticles),
            ]);

            return $this->transformArticles($uniqueArticles);

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $responseBody = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body';
            Log::error('NYTimes API Client Error', [
                'status' => $e->getResponse() ? $e->getResponse()->getStatusCode() : 'N/A',
                'message' => $e->getMessage(),
                'response_body' => $responseBody,
            ]);
            return [];
        } catch (\Exception $e) {
            Log::error('NYTimes Service Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return [];
        }
    }

    private function transformArticles(array $articles): array
    {
        $transformed = [];

        foreach ($articles as $article) {
            try {
                // Top Stories API response format is different from Article Search
                // Extract image from multimedia array
                $multimedia = $article['multimedia'] ?? [];
                $imageUrl = null;
                
                if (!empty($multimedia)) {
                    // Top Stories API multimedia is an array of objects
                    // Find the largest/main image (usually the first or one marked as main)
                    $image = collect($multimedia)->first(function ($item) {
                        return isset($item['type']) && $item['type'] === 'image' && 
                               isset($item['subtype']) && in_array($item['subtype'], ['wide', 'xlarge', 'thumbnail']);
                    }) ?? collect($multimedia)->first(function ($item) {
                        return isset($item['type']) && $item['type'] === 'image';
                    });
                    
                    if ($image && isset($image['url'])) {
                        // Top Stories API returns full URLs
                        if (str_starts_with($image['url'], 'http')) {
                            $imageUrl = $image['url'];
                        } else {
                            $imageUrl = 'https://www.nytimes.com/' . ltrim($image['url'], '/');
                        }
                    }
                }

                // Extract author - Top Stories API byline is usually a string
                $author = null;
                $byline = $article['byline'] ?? null;
                
                if (is_string($byline)) {
                    // Usually format is "By AUTHOR NAME" or "By A. B. AUTHOR"
                    $author = preg_replace('/^By\s+/i', '', trim($byline));
                } elseif (is_array($byline)) {
                    // Sometimes it's an object
                    $author = $byline['original'] ?? $byline['person'] ?? null;
                    if (is_string($author)) {
                        $author = preg_replace('/^By\s+/i', '', trim($author));
                    }
                }

                // Top Stories API uses different field names
                $title = $article['title'] ?? '';
                $description = $article['abstract'] ?? '';
                $url = $article['url'] ?? '';
                $publishedDate = $article['published_date'] ?? $article['updated_date'] ?? null;
                $section = $article['section'] ?? null;
                $subsection = $article['subsection'] ?? null;

                $transformed[] = [
                    'title' => $title,
                    'description' => $description,
                    'content' => $description, // Top Stories doesn't provide full content
                    'url' => $url,
                    'image_url' => $imageUrl,
                    'published_at' => $publishedDate 
                        ? \Carbon\Carbon::parse($publishedDate) 
                        : now(),
                    'source_name' => 'The New York Times',
                    'category_name' => $section,
                    'author' => $author ?: null,
                    'api_source' => 'nytimes',
                    'api_id' => $article['uri'] ?? md5($url),
                    'metadata' => [
                        'section' => $section,
                        'subsection' => $subsection,
                        'multimedia' => $multimedia,
                        'byline' => $byline,
                    ],
                ];
            } catch (\Exception $e) {
                Log::error('NYTimes Transform Article Error', [
                    'article_url' => $article['url'] ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        return $transformed;
    }

    public function getSourceName(): string
    {
        return 'nytimes';
    }
}

