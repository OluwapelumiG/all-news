<?php

namespace App\Services\News;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class NewsApiService implements NewsServiceInterface
{
    private Client $client;
    private string $apiKey;
    private string $baseUrl = 'https://newsapi.org/v2';

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = config('services.newsapi.key', '');
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            $query = [
                'apiKey' => $this->apiKey,
                'language' => 'en',
                'pageSize' => $params['pageSize'] ?? 100,
                'page' => $params['page'] ?? 1,
            ];

            if (!empty($params['keywords'])) {
                $query['q'] = $params['keywords'];
            }

            if (!empty($params['category'])) {
                $query['category'] = $params['category'];
            }

            if (!empty($params['sources'])) {
                $query['sources'] = is_array($params['sources']) 
                    ? implode(',', $params['sources']) 
                    : $params['sources'];
            }

            if (!empty($params['from']) || !empty($params['to'])) {
                $query['from'] = $params['from'] ?? now()->subDays(7)->toDateString();
                $query['to'] = $params['to'] ?? now()->toDateString();
            }

            $endpoint = $params['endpoint'] ?? 'everything';
            $response = $this->client->get("{$this->baseUrl}/{$endpoint}", [
                'query' => $query,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['status'] !== 'ok') {
                Log::error('NewsAPI Error', ['response' => $data]);
                return [];
            }

            return $this->transformArticles($data['articles'] ?? [], $params);

        } catch (\Exception $e) {
            Log::error('NewsAPI Service Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return [];
        }
    }

    private function transformArticles(array $articles, array $params): array
    {
        $transformed = [];

        foreach ($articles as $article) {
            $transformed[] = [
                'title' => $article['title'] ?? '',
                'description' => $article['description'] ?? '',
                'content' => $article['content'] ?? '',
                'url' => $article['url'] ?? '',
                'image_url' => $article['urlToImage'] ?? null,
                'published_at' => isset($article['publishedAt']) 
                    ? \Carbon\Carbon::parse($article['publishedAt']) 
                    : now(),
                'source_name' => $article['source']['name'] ?? 'Unknown',
                'source_id' => $article['source']['id'] ?? null,
                'author' => $article['author'] ?? null,
                'api_source' => 'newsapi',
                'api_id' => $article['url'] ?? md5($article['title'] ?? ''),
                'metadata' => [
                    'source' => $article['source'] ?? [],
                    'author' => $article['author'] ?? null,
                ],
            ];
        }

        return $transformed;
    }

    public function getSourceName(): string
    {
        return 'newsapi';
    }
}

