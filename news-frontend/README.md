# AllNews Frontend

The React frontend application for the AllNews aggregator platform. A modern, responsive web application for browsing and managing news articles.

## About

The frontend provides:
- User authentication and registration
- Article browsing and search
- Personalized news feed
- Article saving/bookmarking
- User preferences management
- Mobile-responsive design

## Tech Stack

- **Framework**: React 19
- **Language**: TypeScript
- **Build Tool**: Vite
- **Routing**: React Router
- **HTTP Client**: Axios
- **Styling**: CSS Modules

## Project Structure

```
news-frontend/
├── src/
│   ├── components/
│   │   ├── article/
│   │   │   └── ArticleCard.tsx         # Article display component
│   │   ├── common/
│   │   │   └── SearchBar.tsx          # Search functionality
│   │   └── layout/
│   │       ├── Header.tsx             # Navigation header
│   │       └── Hero.tsx                # Landing page hero
│   ├── contexts/
│   │   └── AuthContext.tsx            # Authentication context
│   ├── pages/
│   │   ├── Home.tsx                   # Landing page
│   │   ├── Articles.tsx               # Articles listing
│   │   ├── Feed.tsx                   # Personalized feed
│   │   ├── Saved.tsx                  # Saved articles
│   │   ├── Preferences.tsx            # User preferences
│   │   ├── Login.tsx                  # Login page
│   │   └── Register.tsx               # Registration page
│   ├── services/
│   │   └── api.ts                     # API service layer
│   └── types/
│       └── index.ts                   # TypeScript type definitions
├── public/                            # Static assets
├── Dockerfile                         # Production Docker image
└── nginx.conf                         # Nginx configuration
```

## Features

- **Authentication**: Secure login and registration
- **Article Browsing**: Search, filter, and browse articles
- **Personalized Feed**: Custom feed based on preferences
- **Article Saving**: Bookmark articles for later
- **Responsive Design**: Works on desktop, tablet, and mobile
- **Green Minimalist UI**: Clean, modern design

## How to Run

### Using Docker (Recommended)

1. **Start Frontend Container**:
```bash
cd news-frontend
VITE_API_URL=http://localhost:8000/api docker-compose up -d --build
```

**Note**: If backend is running in Docker on Mac/Windows:
```bash
VITE_API_URL=http://host.docker.internal:8000/api docker-compose up -d --build
```

The frontend will be available at `http://localhost:3000`

2. **View Logs**:
```bash
docker-compose logs -f
```

3. **Stop Service**:
```bash
docker-compose down
```

### Local Development

1. **Install Dependencies**:
```bash
npm install
```

2. **Setup Environment**:
Create a `.env` file:
```env
VITE_API_URL=http://localhost:8000/api
```

3. **Start Development Server**:
```bash
npm run dev
```

The application will be available at `http://localhost:5173` (Vite default port)

4. **Build for Production**:
```bash
npm run build
```

## Environment Variables

- `VITE_API_URL` - Backend API URL (default: `http://localhost:8000/api`)

This must be set at **build time** when using Docker, or in `.env` file for local development.

## Available Scripts

- `npm run dev` - Start development server
- `npm run build` - Build for production
- `npm run preview` - Preview production build
- `npm run lint` - Run ESLint

## Component Overview

- **ArticleCard** - Displays article with title, description, image, and metadata
- **SearchBar** - Search articles by keywords
- **Header** - Navigation with auth status
- **Hero** - Landing page hero section
- **AuthContext** - Manages authentication state globally

## Pages

- **Home** (`/`) - Landing page
- **Articles** (`/articles`) - Browse all articles
- **Feed** (`/feed`) - Personalized feed (requires auth)
- **Saved** (`/saved`) - Saved articles (requires auth)
- **Preferences** (`/preferences`) - User preferences (requires auth)
- **Login** (`/login`) - User login
- **Register** (`/register`) - User registration

## API Integration

The frontend communicates with the backend through the API service (`src/services/api.ts`). All API calls include authentication tokens when available.

**Base API URL**: Configured via `VITE_API_URL` environment variable.

## Design System

- **Primary Color**: `#4CAF50` (Green)
- **Text Color**: `#1a1a1a` (Dark Gray)
- **Background**: `#ffffff` (White) and `#f5f5f5` (Light Gray)
- **Spacing**: 8px grid system
- **Typography**: System fonts

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

---

**Built with React ❤️**
