import React, { useState, useEffect } from 'react';
import { Hero } from '../components/layout/Hero';
import { SearchBar } from '../components/common/SearchBar';
import { ArticleCard } from '../components/article/ArticleCard';
import { articleService } from '../services/api';
import type { Article } from '../types';
import './Home.css';

export const Home: React.FC = () => {
  const [articles, setArticles] = useState<Article[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [currentPage, setCurrentPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);

  useEffect(() => {
    loadArticles();
  }, [currentPage]);

  const loadArticles = async () => {
    setLoading(true);
    try {
      const response = await articleService.getAll({
        page: currentPage,
        per_page: 12,
        search: search || undefined,
      });
      setArticles((prev) => (currentPage === 1 ? response.data : [...prev, ...response.data]));
      setHasMore(response.current_page < response.last_page);
    } catch (error) {
      console.error('Failed to load articles:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleSearch = () => {
    setCurrentPage(1);
    loadArticles();
  };

  return (
    <div className="home-page">
      <Hero
        title="Your Daily Dose of News, Curated."
        subtitle="Stay informed with the latest articles from trusted sources around the world."
      >
        <div className="hero-search">
          <SearchBar value={search} onChange={setSearch} onSearch={handleSearch} />
        </div>
      </Hero>

      <div className="container">
        {loading && articles.length === 0 ? (
          <div className="loading">
            <div className="spinner"></div>
          </div>
        ) : (
          <>
            <div className="articles-grid">
              {articles.map((article) => (
                <ArticleCard key={article.id} article={article} />
              ))}
            </div>
            {hasMore && (
              <div className="load-more">
                <button
                  onClick={() => setCurrentPage((p) => p + 1)}
                  className="btn btn-outline"
                  disabled={loading}
                >
                  {loading ? 'Loading...' : 'Load More'}
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
};

