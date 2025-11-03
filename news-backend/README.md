# AllNews Backend

The Laravel backend API for the AllNews aggregator platform. This service handles news article collection, storage, user authentication, and provides a RESTful API for the frontend.

## About

The backend is responsible for:
- Fetching news articles from multiple sources (NewsAPI, The Guardian, NYTimes)
- Storing articles in MySQL database
- Managing user authentication and authorization
- Providing personalized news feeds based on user preferences
- Automated daily news scraping (runs at 2 AM)

## Tech Stack

- **Framework**: Laravel 12
- **Database**: MySQL 8.0 (included in Docker setup)
- **Authentication**: Laravel Sanctum
- **HTTP Client**: Guzzle
- **PHP Version**: 8.2+

## Project Structure

```
news-backend/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── ScrapeNews.php          # Scheduled news scraping command
│   ├── Http/
│   │   └── Controllers/                # API controllers
│   ├── Models/                         # Eloquent models
│   └── Services/
│       └── News/                       # News API service integrations
├── database/
│   ├── migrations/                     # Database migrations
│   └── database.sqlite                 # SQLite database file
├── routes/
│   ├── api.php                         # API routes
│   └── console.php                     # Scheduled tasks
└── Dockerfile                          # Docker configuration
```

## Features

- **Multi-Source News Integration**: Fetches from NewsAPI, The Guardian, and NYTimes
- **User Authentication**: Registration, login, logout with Sanctum tokens
- **Personalized Feeds**: Custom feeds based on user preferences
- **Article Management**: Search, filter, and save articles
- **Scheduled Tasks**: Automatic daily news scraping at 2 AM

## How to Run

### Using Docker (Recommended)

1. **Set API Keys and Database Credentials** (optional, defaults provided):
```bash
export NEWSAPI_KEY=your_newsapi_key
export GUARDIAN_API_KEY=your_guardian_api_key
export NYTIMES_API_KEY=your_nytimes_api_key
export DB_DATABASE=allnews
export DB_USERNAME=allnews
export DB_PASSWORD=root
```

2. **Start Services** (MySQL + Backend + Scheduler):
```bash
cd news-backend
docker-compose up -d --build
```

This starts:
- **MySQL** on port 3306
- **Backend API** on port 8000
- **Scheduler** service (runs daily at 2 AM)

The backend will be available at `http://localhost:8000`

3. **View Logs**:
```bash
docker-compose logs -f backend
docker-compose logs -f scheduler
```

4. **Stop Services**:
```bash
docker-compose down
```

### Local Development

1. **Install Dependencies**:
```bash
composer install
```

2. **Setup Environment**:
```bash
cp .env.example .env
php artisan key:generate
```

3. **Configure API Keys** in `.env`:
```env
NEWSAPI_KEY=your_newsapi_key
GUARDIAN_API_KEY=your_guardian_api_key
NYTIMES_API_KEY=your_nytimes_api_key
```

4. **Run Migrations**:
```bash
php artisan migrate
```

5. **Start Server**:
```bash
php artisan serve
```

6. **Run Scheduler** (in separate terminal):
```bash
php artisan schedule:work
```

## API Endpoints

### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user
- `GET /api/me` - Get current user

### Articles
- `GET /api/articles` - List articles (supports query params: search, category, source, from, to, page, per_page)
- `GET /api/articles/{id}` - Get single article
- `GET /api/feed` - Get personalized feed (authenticated)

### Preferences
- `GET /api/preferences` - Get user preferences
- `PUT /api/preferences` - Update preferences
- `GET /api/preferences/options` - Get available options

### Saved Articles
- `GET /api/saved-articles` - List saved articles
- `POST /api/saved-articles/{articleId}` - Save article
- `DELETE /api/saved-articles/{articleId}` - Unsave article
- `GET /api/saved-articles/{articleId}/check` - Check if saved

### News Scraping
- `POST /api/news/fetch` - Manually trigger news scraping

## Scheduled Tasks

News scraping runs automatically **daily at 2:00 AM**. The schedule is defined in `routes/console.php`.

**Manually trigger scraping**:
```bash
# Docker
docker exec -it allnews-backend php artisan news:scrape --days=1

# Local
php artisan news:scrape --days=1
```

**Change schedule**: Edit `routes/console.php`

## Database

The application uses MySQL 8.0. Database credentials can be set via environment variables (defaults: `allnews`/`root`).

**Database connection**:
- Host: `mysql` (from Docker) or `localhost` (external)
- Port: `3306`
- Database: `allnews` (or your `DB_DATABASE` value)
- Username: `allnews` (or your `DB_USERNAME` value)
- Password: `root` (or your `DB_PASSWORD` value)

**Reset database**:
```bash
# From inside container
docker exec -it allnews-backend php artisan migrate:fresh

# Or locally
php artisan migrate:fresh
```

**Manually run migrations** (if needed):
```bash
docker exec -it allnews-backend php artisan migrate
```

**Manually fetch news articles**:
```bash
docker exec -it allnews-backend php artisan news:scrape --days=1
```

## Testing

```bash
php artisan test
```

---

**Built with Laravel ❤️**
