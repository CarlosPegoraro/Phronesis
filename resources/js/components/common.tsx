import { Link, router } from '@inertiajs/react';
import { MessageSquare, BookOpen, ArrowUpRight, ThumbsUp } from 'lucide-react';
import { useState, Children, cloneElement, isValidElement } from 'react';
import type { ReactNode } from 'react';
import type { Post, Listing, Pagination } from '../types';
import { typeLabels, money, conditionLabels, date } from '../types';
import { Button } from './ui/button';
export function Field({
  label,
  error,
  children,
}: {
  label: string;
  error?: string;
  children: ReactNode;
}) {
  return (
    <label className="field">
      <span>{label}</span>
      {Children.map(children, (child) =>
        isValidElement<{ 'aria-label'?: string }>(child) &&
        ['input', 'select', 'textarea'].includes(String(child.type))
          ? cloneElement(child, { 'aria-label': label })
          : child,
      )}
      {error && <small className="error">{error}</small>}
    </label>
  );
}
export function Errors({ errors }: { errors: Record<string, string> }) {
  return Object.keys(errors).length > 0 ? (
    <div role="alert" className="error-box">
      {Object.entries(errors).map(([key, value]) => (
        <p key={key}>{value}</p>
      ))}
    </div>
  ) : null;
}
export function Empty({
  children = 'Ainda não há conteúdos por aqui.',
}: {
  children?: ReactNode;
}) {
  return (
    <div className="empty">
      <BookOpen size={32} />
      <h3>Um espaço para novas ideias</h3>
      <p>{children}</p>
    </div>
  );
}
export function Pager<T>({ page, preserveScroll = true }: { page: Pagination<T>; preserveScroll?: boolean }) {
  return page.links.length > 3 ? (
    <nav className="pagination" aria-label="Paginação">
      {page.links.map((link, i) =>
        link.url ? (
          <Link
            key={i}
            href={link.url}
            className={link.active ? 'active' : ''}
            aria-current={link.active ? 'page' : undefined}
            aria-label={/^\d+$/.test(link.label) ? `Página ${link.label}` : undefined}
            preserveScroll={preserveScroll}
          >
            {i === 0
              ? 'Anterior'
              : i === page.links.length - 1
                ? 'Próxima'
                : link.label}
          </Link>
        ) : (
          <span key={i} aria-disabled>
            {i === 0
              ? 'Anterior'
              : i === page.links.length - 1
                ? 'Próxima'
                : link.label}
          </span>
        ),
      )}
    </nav>
  ) : null;
}
export function Avatar({ name, path }: { name: string; path?: string }) {
  return path ? (
    <img className="avatar" src={'/storage/' + path} alt={name} />
  ) : (
    <span className="avatar" aria-hidden>
      {name
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')}
    </span>
  );
}
export function PostCard({ post }: { post: Post }) {
  return (
    <article className="post-card">
      <div className="post-meta">
        <Link href={'/perfil/' + post.author.username}>
          <Avatar name={post.author.name} path={post.author.avatar_path} />
        </Link>
        <div>
          <Link className="author" href={'/perfil/' + post.author.username}>
            {post.author.name}
          </Link>
          <small>
            {post.community?.name ?? 'Comunidade acadêmica'} ·{' '}
            {date(post.created_at)}
          </small>
        </div>
        <span className="badge">{typeLabels[post.type]}</span>
      </div>
      <Link href={'/publicacoes/' + post.slug}>
        <h2>{post.title}</h2>
        <p>{post.summary}</p>
      </Link>
      <div className="tags">
        {post.tags?.map((t) => (
          <Link key={t.id} href={'/pesquisa?q=' + encodeURIComponent(t.name)}>
            #{t.name}
          </Link>
        ))}
      </div>
      <div className="card-footer">
        <span>
          <ThumbsUp size={15} />
          {post.reactions_count} contribuições úteis
        </span>
        <span>
          <MessageSquare size={15} />
          {post.comments_count} comentários
        </span>
        {post.status !== 'published' && (
          <span className="badge">
            {post.status === 'draft' ? 'Rascunho' : 'Arquivado'}
          </span>
        )}
        <Link className="read-link" href={'/publicacoes/' + post.slug}>
          Ler <ArrowUpRight size={16} />
        </Link>
      </div>
    </article>
  );
}
export function ListingCard({ listing }: { listing: Listing }) {
  return (
    <Link className="listing-card" href={'/sebo/anuncios/' + listing.slug}>
      <div className="book-cover">
        {listing.images?.[0] ? (
          <img
            src={'/storage/' + listing.images[0].path}
            alt={listing.book.title}
          />
        ) : (
          <>
            <BookOpen size={35} />
            <span>{listing.book.title}</span>
          </>
        )}
      </div>
      <div className="listing-info">
        <small>{conditionLabels[listing.condition]}</small>
        <h3>{listing.book.title}</h3>
        <p>{listing.book.authors?.map((a) => a.name).join(', ')}</p>
        <strong>{money(listing.price_cents)}</strong>
        <small>
          {listing.city}, {listing.state}
        </small>
      </div>
    </Link>
  );
}
export function ReportButton({ type, id }: { type: string; id: number }) {
  const [open, setOpen] = useState(false);
  const [reason, setReason] = useState('spam');
  const [description, setDescription] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  return (
    <>
      <button className="text-button" onClick={() => setOpen(true)}>
        Denunciar
      </button>
      {open && (
        <div className="modal-backdrop">
          <section
            role="dialog"
            aria-modal="true"
            aria-label="Denunciar conteúdo"
            className="modal"
          >
            <h2>Denunciar conteúdo</h2>
            <p>A denúncia é confidencial e será analisada por uma pessoa.</p>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                setBusy(true);
                router.post(
                  '/denuncias',
                  { target_type: type, target_id: id, reason, description },
                  {
                    preserveScroll: true,
                    onSuccess: () => setOpen(false),
                    onError: (errors) =>
                      setError(Object.values(errors).join(' ')),
                    onFinish: () => setBusy(false),
                  },
                );
              }}
            >
              <Field label="Motivo">
                <select
                  value={reason}
                  onChange={(e) => setReason(e.target.value)}
                >
                  {Object.entries({
                    spam: 'Spam',
                    harassment: 'Assédio',
                    discrimination: 'Discriminação',
                    personal_attack: 'Ataque pessoal',
                    copyright: 'Direitos autorais',
                    fraud: 'Fraude',
                    inappropriate: 'Conteúdo impróprio',
                    privacy: 'Exposição de dados pessoais',
                    other: 'Outro',
                  }).map(([v, l]) => (
                    <option key={v} value={v}>
                      {l}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label="Detalhes">
                <textarea
                  value={description}
                  onChange={(e) => setDescription(e.target.value)}
                  maxLength={3000}
                />
              </Field>
              {error && <p role="alert">{error}</p>}
              <div className="actions">
                <Button disabled={busy}>Enviar denúncia</Button>
                <Button
                  type="button"
                  variant="outline"
                  onClick={() => setOpen(false)}
                >
                  Cancelar
                </Button>
              </div>
            </form>
          </section>
        </div>
      )}
    </>
  );
}
