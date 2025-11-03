<?php

namespace App\Services\News;

interface NewsServiceInterface
{
    /**
     * Fetch articles from the API
     *
     * @param array $params Query parameters (keywords, categories, date range, etc.)
     * @return array Array of articles
     */
    public function fetchArticles(array $params = []): array;

    /**
     * Get the API source name
     *
     * @return string
     */
    public function getSourceName(): string;
}

