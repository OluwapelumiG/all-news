import { useState, useEffect, type MouseEvent } from 'react';
import { Link } from 'react-router-dom';
import { format } from 'date-fns';
import { useAuth } from '../../contexts/AuthContext';
import { savedArticleService } from '../../services/api';
import type { Article } from '../../types';
import './ArticleCard.css';

interface ArticleCardProps {
  article: Article;
  onSaveChange?: () => void;
}

export function ArticleCard({ article, onSaveChange }: ArticleCardProps) {
  const { isAuthenticated } = useAuth();
  const [isSaved, setIsSaved] = useState(article.is_saved || false);
  const [saving, setSaving] = useState(false);

  // Update isSaved state when article prop changes
  useEffect(() => {
    setIsSaved(article.is_saved || false);
  }, [article.is_saved]);

  const handleSave = async (e: MouseEvent) => {
    e.preventDefault();
    if (!isAuthenticated || saving) return;

    setSaving(true);
    try {
      if (isSaved) {
        await savedArticleService.remove(article.id);
        setIsSaved(false);
      } else {
        await savedArticleService.save(article.id);
        setIsSaved(true);
      }
      onSaveChange?.();
    } catch (error) {
      console.error('Failed to save/unsave article:', error);
    } finally {
      setSaving(false);
    }
  };

  return (
    <Link to={`/articles/${article.id}`} className="article-card">
      {article.image_url && (
        <div className="article-card-image">
          <img src={article.image_url} alt={article.title} />
        </div>
      )}
      <div className="article-card-content">
        <div className="article-card-header">
          <span className="article-source">{article.source?.name || 'Unknown Source'}</span>
          {article.category && (
            <span className="article-category">{article.category.name}</span>
          )}
        </div>
        <h3 className="article-card-title">{article.title}</h3>
        {article.description && (
          <p className="article-card-description">{article.description}</p>
        )}
        <div className="article-card-footer">
          <div className="article-card-meta">
            {article.author && <span className="article-author">{article.author.name}</span>}
            {article.published_at && (
              <span className="article-date">
                {format(new Date(article.published_at), 'MMM d, yyyy')}
              </span>
            )}
          </div>
          {isAuthenticated && (
            <button
              onClick={handleSave}
              className={`save-button ${isSaved ? 'saved' : ''}`}
              disabled={saving}
            >
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                {isSaved ? (
                  <path
                    d="M19 21L12 16L5 21V5C5 3.89543 5.89543 3 7 3H17C18.1046 3 19 3.89543 19 5V21Z"
                    fill="currentColor"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                  />
                ) : (
                  <path
                    d="M19 21L12 16L5 21V5C5 3.89543 5.89543 3 7 3H17C18.1046 3 19 3.89543 19 5V21Z"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                  />
                )}
              </svg>
            </button>
          )}
        </div>
      </div>
    </Link>
  );
}

