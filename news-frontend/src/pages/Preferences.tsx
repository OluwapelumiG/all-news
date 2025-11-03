import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { preferenceService } from '../services/api';
import type { Source, Category, Author } from '../types';
import './Preferences.css';

interface PreferenceData {
  preferred_sources: number[];
  preferred_categories: number[];
  preferred_authors: number[];
}

export const Preferences: React.FC = () => {
  const { isAuthenticated, loading: authLoading } = useAuth();
  const navigate = useNavigate();
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState(false);
  
  const [options, setOptions] = useState<{
    sources: Source[];
    categories: Category[];
    authors: Author[];
  }>({
    sources: [],
    categories: [],
    authors: [],
  });

  const [preferences, setPreferences] = useState<PreferenceData>({
    preferred_sources: [],
    preferred_categories: [],
    preferred_authors: [],
  });

  useEffect(() => {
    if (!authLoading) {
      if (!isAuthenticated) {
        navigate('/login');
        return;
      }
      loadData();
    }
  }, [isAuthenticated, authLoading]);

  const loadData = async () => {
    setLoading(true);
    setError('');
    try {
      const [optionsData, currentPreferences] = await Promise.all([
        preferenceService.getOptions(),
        preferenceService.get(),
      ]);

      setOptions(optionsData);
      
      // Set current preferences
      // The API returns arrays of objects, we need to extract IDs
      const sources = Array.isArray(currentPreferences.preferred_sources)
        ? currentPreferences.preferred_sources.map((s: any) => (typeof s === 'object' ? s.id : s))
        : [];
      const categories = Array.isArray(currentPreferences.preferred_categories)
        ? currentPreferences.preferred_categories.map((c: any) => (typeof c === 'object' ? c.id : c))
        : [];
      const authors = Array.isArray(currentPreferences.preferred_authors)
        ? currentPreferences.preferred_authors.map((a: any) => (typeof a === 'object' ? a.id : a))
        : [];

      setPreferences({
        preferred_sources: sources,
        preferred_categories: categories,
        preferred_authors: authors,
      });
    } catch (err: any) {
      setError(err.response?.data?.message || 'Failed to load preferences');
      console.error('Failed to load preferences:', err);
    } finally {
      setLoading(false);
    }
  };

  const handleToggle = (
    type: 'sources' | 'categories' | 'authors',
    id: number
  ) => {
    setPreferences((prev) => {
      const key = `preferred_${type}` as keyof PreferenceData;
      const current = prev[key] as number[];
      const updated = current.includes(id)
        ? current.filter((itemId) => itemId !== id)
        : [...current, id];
      
      return {
        ...prev,
        [key]: updated,
      };
    });
    setSuccess(false);
    setError('');
  };

  const handleSave = async () => {
    // Validate at least one source is selected
    if (preferences.preferred_sources.length === 0) {
      setError('Please select at least one news source');
      return;
    }

    setSaving(true);
    setError('');
    setSuccess(false);

    try {
      await preferenceService.update(preferences);
      setSuccess(true);
      setTimeout(() => setSuccess(false), 3000);
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
        err.response?.data?.error ||
        'Failed to save preferences'
      );
      console.error('Failed to save preferences:', err);
    } finally {
      setSaving(false);
    }
  };

  const isSelected = (
    type: 'sources' | 'categories' | 'authors',
    id: number
  ): boolean => {
    const key = `preferred_${type}` as keyof PreferenceData;
    return (preferences[key] as number[]).includes(id);
  };

  const areAllSelected = (type: 'sources' | 'categories' | 'authors'): boolean => {
    const key = `preferred_${type}` as keyof PreferenceData;
    const selected = preferences[key] as number[];
    const available = type === 'sources' 
      ? options.sources.map(s => s.id)
      : type === 'categories'
      ? options.categories.map(c => c.id)
      : options.authors.map(a => a.id);
    
    return available.length > 0 && available.every(id => selected.includes(id));
  };

  const handleSelectAll = (type: 'sources' | 'categories' | 'authors') => {
    setPreferences((prev) => {
      const key = `preferred_${type}` as keyof PreferenceData;
      const available = type === 'sources' 
        ? options.sources.map(s => s.id)
        : type === 'categories'
        ? options.categories.map(c => c.id)
        : options.authors.map(a => a.id);
      
      const allSelected = areAllSelected(type);
      
      return {
        ...prev,
        [key]: allSelected ? [] : available,
      };
    });
    setSuccess(false);
    setError('');
  };

  if (authLoading || loading) {
    return (
      <div className="loading">
        <div className="spinner"></div>
      </div>
    );
  }

  return (
    <div className="preferences-page">
      <div className="container">
        <div className="preferences-header">
          <h1>Your Preferences</h1>
          <p className="subtitle">
            Enable or disable news sources to customize your personalized feed.
            You must have at least one source enabled.
          </p>
        </div>

        {error && <div className="error-message">{error}</div>}
        {success && (
          <div className="success-message">
            Preferences saved successfully! Your feed will update automatically.
          </div>
        )}

        <div className="preferences-content">
          {/* Sources Section */}
          <section className="preference-section">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
              <h2 className="section-title" style={{ marginBottom: 0 }}>
                News Sources{' '}
                <span className="required-badge">Required</span>
              </h2>
              <button
                type="button"
                onClick={() => handleSelectAll('sources')}
                className="btn btn-outline"
                style={{ fontSize: '14px', padding: '8px 16px' }}
              >
                {areAllSelected('sources') ? 'Deselect All' : 'Select All'}
              </button>
            </div>
            <p className="section-description">
              Select at least one news source to follow
            </p>
            <div className="preference-grid">
              {options.sources.map((source) => (
                <label
                  key={source.id}
                  className={`preference-item ${
                    isSelected('sources', source.id) ? 'selected' : ''
                  }`}
                >
                  <input
                    type="checkbox"
                    checked={isSelected('sources', source.id)}
                    onChange={() => handleToggle('sources', source.id)}
                  />
                  <div className="preference-item-content">
                    <span className="preference-item-name">{source.name}</span>
                    {source.description && (
                      <span className="preference-item-description">
                        {source.description}
                      </span>
                    )}
                  </div>
                </label>
              ))}
            </div>
            {options.sources.length === 0 && (
              <p className="empty-message">No sources available</p>
            )}
          </section>

          {/* Categories Section */}
          <section className="preference-section">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
              <h2 className="section-title" style={{ marginBottom: 0 }}>Categories</h2>
              <button
                type="button"
                onClick={() => handleSelectAll('categories')}
                className="btn btn-outline"
                style={{ fontSize: '14px', padding: '8px 16px' }}
              >
                {areAllSelected('categories') ? 'Deselect All' : 'Select All'}
              </button>
            </div>
            <p className="section-description">
              Select categories you're interested in (optional)
            </p>
            <div className="preference-grid">
              {options.categories.map((category) => (
                <label
                  key={category.id}
                  className={`preference-item ${
                    isSelected('categories', category.id) ? 'selected' : ''
                  }`}
                >
                  <input
                    type="checkbox"
                    checked={isSelected('categories', category.id)}
                    onChange={() => handleToggle('categories', category.id)}
                  />
                  <div className="preference-item-content">
                    <span className="preference-item-name">
                      {category.name}
                    </span>
                    {category.description && (
                      <span className="preference-item-description">
                        {category.description}
                      </span>
                    )}
                  </div>
                </label>
              ))}
            </div>
            {options.categories.length === 0 && (
              <p className="empty-message">No categories available</p>
            )}
          </section>

          {/* Authors Section */}
          <section className="preference-section">
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
              <h2 className="section-title" style={{ marginBottom: 0 }}>Authors</h2>
              <button
                type="button"
                onClick={() => handleSelectAll('authors')}
                className="btn btn-outline"
                style={{ fontSize: '14px', padding: '8px 16px' }}
              >
                {areAllSelected('authors') ? 'Deselect All' : 'Select All'}
              </button>
            </div>
            <p className="section-description">
              Select authors you want to follow (optional)
            </p>
            <div className="preference-grid">
              {options.authors.map((author) => (
                <label
                  key={author.id}
                  className={`preference-item ${
                    isSelected('authors', author.id) ? 'selected' : ''
                  }`}
                >
                  <input
                    type="checkbox"
                    checked={isSelected('authors', author.id)}
                    onChange={() => handleToggle('authors', author.id)}
                  />
                  <div className="preference-item-content">
                    <span className="preference-item-name">{author.name}</span>
                    {author.email && (
                      <span className="preference-item-description">
                        {author.email}
                      </span>
                    )}
                  </div>
                </label>
              ))}
            </div>
            {options.authors.length === 0 && (
              <p className="empty-message">No authors available</p>
            )}
          </section>
        </div>

        <div className="preferences-actions">
          <button
            onClick={handleSave}
            className="btn btn-primary"
            disabled={saving || preferences.preferred_sources.length === 0}
          >
            {saving ? 'Saving...' : 'Save Preferences'}
          </button>
          <button
            onClick={() => navigate('/feed')}
            className="btn btn-outline"
          >
            View Feed
          </button>
        </div>
      </div>
    </div>
  );
};

