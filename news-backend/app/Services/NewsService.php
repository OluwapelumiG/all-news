<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Source;
use App\Services\News\GuardianService;
use App\Services\News\NewsApiService;
use App\Services\News\NewsServiceInterface;
use App\Services\News\NYTimesService;
use Illuminate\Support\Str;

class NewsService
{
    private array $services;

    public function __construct()
    {
        $this->services = [
            'newsapi' => new NewsApiService(),
            'guardian' => new GuardianService(),
            'nytimes' => new NYTimesService(),
        ];
    }

    /**
     * Scrape articles from all available news services
     *
     * @param array $params Query parameters (can include 'exclude' array of service names to skip)
     * @return int Number of articles saved
     */
    public function scrapeAll(array $params = []): int
    {
        $totalSaved = 0;
        $exclude = $params['exclude'] ?? [];

        foreach ($this->services as $serviceName => $service) {
            // Skip excluded services
            if (in_array($serviceName, $exclude)) {
                \Log::info("Skipping {$serviceName} as requested");
                continue;
            }

            try {
                \Log::info("Fetching articles from {$serviceName}");
                $articles = $service->fetchArticles($params);
                $saved = $this->saveArticles($articles, $serviceName);
                \Log::info("Saved {$saved} articles from {$serviceName}");
                $totalSaved += $saved;
            } catch (\Exception $e) {
                \Log::error("Failed to scrape from {$serviceName}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $totalSaved;
    }

    /**
     * Save articles to database
     *
     * @param array $articles
     * @param string $apiSource
     * @return int Number of articles saved
     */
    private function saveArticles(array $articles, string $apiSource): int
    {
        $saved = 0;

        foreach ($articles as $articleData) {
            try {
                // Get or create source
                $source = Source::firstOrCreate(
                    [
                        'api_source' => $apiSource,
                        'api_id' => $articleData['source_id'] ?? null,
                    ],
                    [
                        'name' => $articleData['source_name'] ?? ucfirst($apiSource),
                        'slug' => Str::slug($articleData['source_name'] ?? $apiSource),
                        'url' => $articleData['metadata']['source']['url'] ?? null,
                        'is_active' => true,
                    ]
                );

                // Get or create category if provided
                $category = null;
                if (!empty($articleData['category_name'])) {
                    $category = Category::firstOrCreate(
                        [
                            'slug' => Str::slug($articleData['category_name']),
                        ],
                        [
                            'name' => $articleData['category_name'],
                            'api_source' => $apiSource,
                        ]
                    );
                }

                // Get or create author if provided
                $author = null;
                if (!empty($articleData['author'])) {
                    $author = Author::firstOrCreate(
                        [
                            'name' => $articleData['author'],
                            'source_id' => $source->id,
                        ],
                        [
                            'api_source' => $apiSource,
                        ]
                    );
                }

                // Create or update article
                Article::updateOrCreate(
                    [
                        'url' => $articleData['url'],
                    ],
                    [
                        'title' => $articleData['title'],
                        'description' => $articleData['description'],
                        'content' => $articleData['content'],
                        'image_url' => $articleData['image_url'],
                        'published_at' => $articleData['published_at'],
                        'source_id' => $source->id,
                        'category_id' => $category?->id,
                        'author_id' => $author?->id,
                        'api_source' => $apiSource,
                        'api_id' => $articleData['api_id'],
                        'metadata' => $articleData['metadata'] ?? [],
                    ]
                );

                $saved++;
            } catch (\Exception $e) {
                \Log::error('Failed to save article', [
                    'article' => $articleData['title'] ?? 'Unknown',
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $saved;
    }

    /**
     * Get a specific news service
     *
     * @param string $serviceName
     * @return NewsServiceInterface|null
     */
    public function getService(string $serviceName): ?NewsServiceInterface
    {
        return $this->services[$serviceName] ?? null;
    }
}

