<?php

namespace App\Console\Commands;

use App\Services\NewsService;
use Illuminate\Console\Command;

class ScrapeNews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:scrape {--keywords=} {--category=} {--days=1} {--exclude=* : Services to exclude (e.g., guardian, newsapi)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape news articles from all configured news APIs';

    /**
     * Execute the console command.
     */
    public function handle(NewsService $newsService): int
    {
        $this->info('Starting news scraping...');

        $params = [];
        
        if ($this->option('keywords')) {
            $params['keywords'] = $this->option('keywords');
        }

        if ($this->option('category')) {
            $params['category'] = $this->option('category');
        }

        $days = (int) $this->option('days');
        $params['from'] = now()->subDays($days)->toDateString();
        $params['to'] = now()->toDateString();

        // Optional: exclude services
        if ($this->option('exclude')) {
            $params['exclude'] = $this->option('exclude');
            $this->info('Excluding services: ' . implode(', ', $params['exclude']));
        }

        $saved = $newsService->scrapeAll($params);

        $this->info("Successfully scraped and saved {$saved} articles.");

        return Command::SUCCESS;
    }
}
