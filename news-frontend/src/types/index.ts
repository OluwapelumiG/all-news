export interface User {
  id: number;
  name: string;
  email: string;
  created_at: string;
  updated_at: string;
}

export interface Article {
  id: number;
  title: string;
  description: string | null;
  content: string | null;
  url: string;
  image_url: string | null;
  published_at: string | null;
  source_id: number;
  category_id: number | null;
  author_id: number | null;
  api_source: string | null;
  api_id: string | null;
  metadata: any;
  created_at: string;
  updated_at: string;
  source?: Source;
  category?: Category;
  author?: Author;
  is_saved?: boolean;
}

export interface Source {
  id: number;
  name: string;
  slug: string;
  api_source: string | null;
  api_id: string | null;
  description: string | null;
  url: string | null;
  logo_url: string | null;
  is_active: boolean;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  api_source: string | null;
  description: string | null;
}

export interface Author {
  id: number;
  name: string;
  email: string | null;
  source_id: number | null;
}

export interface UserPreference {
  preferred_sources: number[];
  preferred_categories: number[];
  preferred_authors: number[];
}

export interface AuthResponse {
  user: User;
  token: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

