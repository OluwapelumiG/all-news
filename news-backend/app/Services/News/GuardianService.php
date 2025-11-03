<?php

namespace App\Services\News;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class GuardianService implements NewsServiceInterface
{
    private Client $client;
    private string $apiKey;
    private string $baseUrl = 'https://content.guardianapis.com';

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = config('services.guardian.key', '');
    }

    public function fetchArticles(array $params = []): array
    {
        try {
            $query = [
                'api-key' => $this->apiKey,
                'page-size' => $params['pageSize'] ?? 50,
                'page' => $params['page'] ?? 1,
                'show-fields' => 'headline,trailText,body,thumbnail,byline',
                'show-tags' => 'all',
            ];

            if (!empty($params['keywords'])) {
                $query['q'] = $params['keywords'];
            }

            if (!empty($params['category'])) {
                $query['section'] = $params['category'];
            }

            if (!empty($params['from'])) {
                $query['from-date'] = date('Y-m-d', strtotime($params['from']));
            }

            if (!empty($params['to'])) {
                $query['to-date'] = date('Y-m-d', strtotime($params['to']));
            }

            $response = $this->client->get("{$this->baseUrl}/search", [
                'query' => $query,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['response']['status'] !== 'ok') {
                Log::error('Guardian API Error', ['response' => $data]);
                return [];
            }

            return $this->transformArticles($data['response']['results'] ?? []);

        } catch (\Exception $e) {
            Log::error('Guardian Service Error', [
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
            $fields = $article['fields'] ?? [];
            $tags = $article['tags'] ?? [];
            $author = !empty($tags) ? $tags[0]['webTitle'] ?? null : null;

            $transformed[] = [
                'title' => $fields['headline'] ?? $article['webTitle'] ?? '',
                'description' => $fields['trailText'] ?? '',
                'content' => $fields['body'] ?? '',
                'url' => $article['webUrl'] ?? '',
                'image_url' => $fields['thumbnail'] ?? null,
                'published_at' => isset($article['webPublicationDate']) 
                    ? \Carbon\Carbon::parse($article['webPublicationDate']) 
                    : now(),
                'source_name' => 'The Guardian',
                'category_name' => $article['sectionName'] ?? null,
                'author' => $author,
                'api_source' => 'guardian',
                'api_id' => $article['id'] ?? md5($article['webUrl'] ?? ''),
                'metadata' => [
                    'section' => $article['sectionId'] ?? null,
                    'section_name' => $article['sectionName'] ?? null,
                    'tags' => $tags,
                ],
            ];
        }

        return $transformed;
    }

    public function getSourceName(): string
    {
        return 'guardian';
    }
}

