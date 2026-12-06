import type { JSONContent } from '@tiptap/react';
export type Content = JSONContent;
export interface User {
  id: number;
  name: string;
  username: string;
  role?: string;
  email_verified_at?: string | null;
  bio?: string;
  academic_type?: string;
  institution?: string;
  course?: string;
  education?: string;
  location?: string;
  lattes_url?: string;
  orcid?: string;
  website?: string;
  avatar_path?: string;
  created_at?: string;
}
export interface Area {
  id: number;
  name: string;
  slug: string;
}
export interface Community {
  id: number;
  name: string;
  slug: string;
  description: string;
  rules?: string;
  members_count: number;
  area?: Area;
  suggestion_reason?: string;
}
export interface Reference {
  id?: number;
  type: string;
  author: string;
  title: string;
  year: number | null;
  publisher: string;
  doi: string;
  isbn: string;
  url: string;
  accessed_at: string;
}
export interface Attachment {
  id: number;
  name: string;
  mime: string;
  size: number;
}
export interface Post {
  id: number;
  title: string;
  slug: string;
  type: string;
  summary?: string;
  content: Content;
  status: string;
  visibility: string;
  author: User;
  community?: Community;
  area?: Area;
  community_id?: number;
  academic_area_id: number;
  book_id?: number;
  tags: { id: number; name: string }[];
  references?: Reference[];
  attachments?: Attachment[];
  comments_count: number;
  reactions_count: number;
  created_at: string;
  published_at?: string;
  pinned?: boolean;
}
export interface Comment {
  id: number;
  body: string;
  author: User;
  user_id: number;
  parent_id: number | null;
  accepted: boolean;
  created_at: string;
  updated_at: string;
  reactions_count: number;
}
export interface Edition {
  id: number;
  isbn?: string;
  publisher?: string;
  year?: number;
  edition_number?: string;
  language?: string;
  pages?: number;
}
export interface Book {
  id: number;
  title: string;
  slug: string;
  description?: string;
  authors: { id: number; name: string }[];
  editions?: Edition[];
}
export interface Listing {
  id: number;
  slug: string;
  book: Book;
  edition?: Edition;
  book_id: number;
  book_edition_id?: number;
  description: string;
  price_cents: number;
  condition: string;
  city: string;
  state: string;
  pickup: boolean;
  shipping: boolean;
  status: string;
  seller: User;
  user_id: number;
  images: { id: number; path: string }[];
}
export interface Pagination<T> {
  data: T[];
  links: { url: string | null; label: string; active: boolean }[];
  total: number;
  current_page: number;
  last_page: number;
  from: number | null;
  to: number | null;
  per_page: number;
}
export interface Shared {
  auth: { user: User | null; unread: number };
  flash: { success?: string; error?: string };
  myCommunities: Community[];
  [key: string]: unknown;
}
export const typeLabels: Record<string, string> = {
  discussion: 'Discussão',
  study_note: 'Nota de estudo',
  review: 'Resenha',
  reference_share: 'Referência',
};
export const statusLabels: Record<string, string> = {
  draft: 'Rascunho',
  published: 'Publicado',
  archived: 'Arquivado',
  hidden: 'Oculto',
  removed: 'Removido',
  active: 'Disponível',
  reserved: 'Reservado',
  sold: 'Vendido',
  inactive: 'Inativo',
  pending: 'Pendente',
  under_review: 'Em análise',
  resolved: 'Resolvido',
  dismissed: 'Descartado',
};
export const conditionLabels: Record<string, string> = {
  new: 'Novo',
  like_new: 'Seminovo',
  good: 'Bom',
  fair: 'Regular',
};
export const money = (cents: number) =>
  new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(
    cents / 100,
  );
export const date = (value: string) =>
  new Date(value).toLocaleDateString('pt-BR');
