import axios from 'axios';
import type { Article, AuthResponse, PaginatedResponse, User, UserPreference, Source, Category, Author } from '../types';

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Add token to requests if available
api.interceptors.request.use((config: any) => {
  const token = localStorage.getItem('token');
  if (token && config.headers) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export const authService = {
  register: async (name: string, email: string, password: string, password_confirmation: string): Promise<AuthResponse> => {
    const response = await api.post<AuthResponse>('/register', {
      name,
      email,
      password,
      password_confirmation,
    });
    if (response.data.token) {
      localStorage.setItem('token', response.data.token);
    }
    return response.data;
  },

  login: async (email: string, password: string): Promise<AuthResponse> => {
    const response = await api.post<AuthResponse>('/login', {
      email,
      password,
    });
    if (response.data.token) {
      localStorage.setItem('token', response.data.token);
    }
    return response.data;
  },

  logout: async (): Promise<void> => {
    await api.post('/logout');
    localStorage.removeItem('token');
  },

  me: async (): Promise<User> => {
    const response = await api.get<User>('/me');
    return response.data;
  },
};

export const articleService = {
  getAll: async (params?: {
    search?: string;
    category?: string;
    source?: string;
    from?: string;
    to?: string;
    sort_by?: string;
    sort_order?: 'asc' | 'desc';
    per_page?: number;
    page?: number;
  }): Promise<PaginatedResponse<Article>> => {
    const response = await api.get<PaginatedResponse<Article>>('/articles', { params });
    return response.data;
  },

  getOne: async (id: number): Promise<Article> => {
    const response = await api.get<Article>(`/articles/${id}`);
    return response.data;
  },

  getPersonalizedFeed: async (params?: {
    per_page?: number;
    page?: number;
  }): Promise<PaginatedResponse<Article>> => {
    const response = await api.get<PaginatedResponse<Article>>('/feed', { params });
    return response.data;
  },
};

export const preferenceService = {
  get: async (): Promise<UserPreference & { preferred_sources: Source[]; preferred_categories: Category[]; preferred_authors: Author[] }> => {
    const response = await api.get('/preferences');
    return response.data;
  },

  update: async (preferences: UserPreference): Promise<{ message: string; preference: UserPreference }> => {
    const response = await api.put('/preferences', preferences);
    return response.data;
  },

  getOptions: async (): Promise<{ sources: Source[]; categories: Category[]; authors: Author[] }> => {
    const response = await api.get('/preferences/options');
    return response.data;
  },
};

export const savedArticleService = {
  getAll: async (): Promise<PaginatedResponse<{ id: number; article: Article }>> => {
    const response = await api.get('/saved-articles');
    return response.data;
  },

  save: async (articleId: number): Promise<{ message: string; saved_article: any }> => {
    const response = await api.post(`/saved-articles/${articleId}`);
    return response.data;
  },

  remove: async (articleId: number): Promise<{ message: string }> => {
    const response = await api.delete(`/saved-articles/${articleId}`);
    return response.data;
  },

  check: async (articleId: number): Promise<{ is_saved: boolean }> => {
    const response = await api.get(`/saved-articles/${articleId}/check`);
    return response.data;
  },
};

export const newsService = {
  fetch: async (days: number = 1): Promise<{ message: string; articles_saved: number }> => {
    const response = await api.post('/news/fetch', { days });
    return response.data;
  },
};

export default api;

