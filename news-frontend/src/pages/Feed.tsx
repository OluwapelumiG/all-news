import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { Hero } from '../components/layout/Hero';
import { ArticleCard } from '../components/article/ArticleCard';
import { articleService, newsService } from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import type { Article } from '../types';
import './Feed.css';

export const Feed: React.FC = () => {
  const { isAuthenticated, loading: authLoading } = useAuth();
  const navigate = useNavigate();
  const [articles, setArticles] = useState<Article[]>([]);
  const [loading, setLoading] = useState(true);
  const [fetching, setFetching] = useState(false);
  const [currentPage, setCurrentPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [fetchMessage, setFetchMessage] = useState<string | null>(null);

  useEffect(() => {
    if (!authLoading) {
      if (!isAuthenticated) {
        navigate('/login');
        return;
      }
      loadFeed();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isAuthenticated, authLoading, currentPage]);

  const loadFeed = async () => {
    setLoading(true);
    try {
      const response = await articleService.getPersonalizedFeed({
        page: currentPage,
        per_page: 12,
      });
      setArticles((prev) => (currentPage === 1 ? response.data : [...prev, ...response.data]));
      setHasMore(response.current_page < response.last_page);
    } catch (error) {
      console.error('Failed to load feed:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleFetchNews = async () => {
    setFetching(true);
    setFetchMessage(null);
    try {
      const result = await newsService.fetch(1);
      setFetchMessage(`Successfully fetched ${result.articles_saved} new articles!`);
      // Reload the feed after fetching
      setCurrentPage(1);
      setArticles([]); // Clear current articles
      setTimeout(async () => {
        await loadFeed();
        setFetchMessage(null);
      }, 1500);
    } catch (error: any) {
      setFetchMessage(error.response?.data?.message || 'Failed to fetch news');
      console.error('Failed to fetch news:', error);
    } finally {
      setFetching(false);
    }
  };

  if (authLoading) {
    return (
      <div className="loading">
        <div className="spinner"></div>
      </div>
    );
  }

  return (
    <div className="feed-page">
      <Hero
        title="Your Personalized News Feed"
        subtitle="Articles curated based on your preferences"
      />

      <div className="container">
        <div className="feed-actions" style={{ marginBottom: '24px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <div>
            {fetchMessage && (
              <div style={{
                padding: '12px 16px',
                borderRadius: '4px',
                backgroundColor: fetchMessage.includes('Successfully') ? '#4CAF50' : '#f44336',
                color: 'white',
                marginBottom: '12px',
                fontSize: '14px'
              }}>
                {fetchMessage}
              </div>
            )}
          </div>
          <button
            onClick={handleFetchNews}
            className="btn btn-primary"
            disabled={fetching}
            style={{ minWidth: '150px' }}
          >
            {fetching ? 'Fetching...' : 'Refresh News'}
          </button>
        </div>

        {loading && articles.length === 0 ? (
          <div className="loading">
            <div className="spinner"></div>
          </div>
        ) : articles.length === 0 ? (
          <div className="empty-state">
            <p>No articles in your feed yet.</p>
            <p style={{ marginTop: '12px' }}>
              Please set your preferences to see personalized articles, or click "Refresh News" to fetch articles from your preferred sources.
            </p>
            <button
              onClick={() => navigate('/preferences')}
              className="btn btn-primary"
              style={{ marginTop: '16px' }}
            >
              Set Preferences
            </button>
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

