import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { Hero } from '../components/layout/Hero';
import { ArticleCard } from '../components/article/ArticleCard';
import { savedArticleService } from '../services/api';
import { useAuth } from '../contexts/AuthContext';
import type { Article } from '../types';
import './Saved.css';

export const Saved: React.FC = () => {
  const { isAuthenticated, loading: authLoading } = useAuth();
  const navigate = useNavigate();
  const [articles, setArticles] = useState<Article[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!authLoading) {
      if (!isAuthenticated) {
        navigate('/login');
        return;
      }
      loadSaved();
    }
  }, [isAuthenticated, authLoading]);

  const loadSaved = async () => {
    setLoading(true);
    try {
      const response = await savedArticleService.getAll();
      // Map articles and ensure is_saved is set to true for all saved articles
      setArticles(response.data.map((item: any) => ({
        ...item.article,
        is_saved: true, // All articles on saved page are saved
      })));
    } catch (error) {
      console.error('Failed to load saved articles:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleUnsave = async (articleId: number) => {
    try {
      await savedArticleService.remove(articleId);
      // Remove the article from the list after unsaving
      setArticles((prev) => prev.filter((article) => article.id !== articleId));
    } catch (error) {
      console.error('Failed to unsave article:', error);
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
    <div className="saved-page">
      <Hero
        title="Your Saved Articles"
        subtitle="Articles you've bookmarked for later"
      />

      <div className="container">
        {loading ? (
          <div className="loading">
            <div className="spinner"></div>
          </div>
        ) : articles.length === 0 ? (
          <div className="empty-state">
            <p>You haven't saved any articles yet. Start saving articles you want to read later!</p>
          </div>
        ) : (
          <div className="articles-grid">
            {articles.map((article) => (
              <ArticleCard 
                key={article.id} 
                article={article} 
                onSaveChange={() => handleUnsave(article.id)} 
              />
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

