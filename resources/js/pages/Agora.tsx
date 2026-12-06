import { Head, Link, usePage } from '@inertiajs/react';
import { PenLine, ArrowUpRight } from 'lucide-react';
import type { Shared, Post, Community, Listing, Pagination } from '../types';
import { Avatar, PostCard, Pager, Empty } from '../components/common';
export default function Agora({
  posts,
  feed,
  suggestions,
  recentNotes,
  recentListings,
}: {
  posts: Pagination<Post>;
  feed: string;
  suggestions: Community[];
  recentNotes: Post[];
  recentListings: Listing[];
}) {
  const { auth } = usePage<Shared>().props;
  return (
    <>
      <Head title="Ágora" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Seu espaço de diálogo</span>
          <h1>Ágora</h1>
          <p>
            Olá, {auth.user?.name.split(' ')[0]}. Que ideia vamos explorar hoje?
          </p>
        </div>
      </div>
      <div className="agora-grid">
        <div>
          <div className="composer">
            <Avatar name={auth.user?.name ?? ''} />
            <Link href="/publicacoes/criar">
              Compartilhe uma ideia, uma pergunta, uma descoberta…
            </Link>
            <Link href="/publicacoes/criar" aria-label="Nova publicação">
              <PenLine size={19} />
            </Link>
          </div>
          <nav className="tabs">
            {[
              ['mine', 'Meu feed'],
              ['recent', 'Recentes'],
              ['featured', 'Em destaque'],
            ].map(([v, l]) => (
              <Link
                className={feed === v ? 'active' : ''}
                href={'/agora?feed=' + v}
                key={v}
              >
                {l}
              </Link>
            ))}
          </nav>
          {feed === 'featured' && (
            <p className="notice">
              Ordenação: duas vezes as contribuições úteis + comentários
              publicados. Em empate, primeiro o mais recente.
            </p>
          )}
          {posts.data.map((p) => (
            <PostCard key={p.id} post={p} />
          ))}
          {!posts.data.length && (
            <Empty>
              Ingresse em comunidades ou acompanhe pessoas para começar seu
              feed.
            </Empty>
          )}
          <Pager page={posts} />
        </div>
        <aside className="right-rail">
          <section className="aside-card">
            <h3>Encontre sua comunidade</h3>
            {suggestions.map((c) => (
              <Link key={c.id} href={'/comunidades/' + c.slug}>
                {c.name}
                <small>{c.members_count} membros</small>
                <small>{c.suggestion_reason}</small>
              </Link>
            ))}
            <Link href="/comunidades">
              Explorar comunidades <ArrowUpRight size={12} />
            </Link>
          </section>
          <section className="aside-card">
            <h3>Para aprofundar</h3>
            {recentNotes.map((p) => (
              <Link key={p.id} href={'/publicacoes/' + p.slug}>
                {p.title}
                <small>{p.author.name}</small>
              </Link>
            ))}
            {!recentNotes.length && (
              <small>As novas notas aparecerão aqui.</small>
            )}
          </section>
          <section className="aside-card">
            <h3>No sebo acadêmico</h3>
            {recentListings.map((l) => (
              <Link key={l.id} href={'/sebo/anuncios/' + l.slug}>
                {l.book.title}
                <small>
                  {l.city}, {l.state}
                </small>
              </Link>
            ))}
            {!recentListings.length && (
              <small>Novos livros, novos encontros.</small>
            )}
          </section>
          <p className="aside-quote">“O conhecimento começa na admiração.”</p>
          <small>
            Uma comunidade de perguntas,
            <br />
            perspectivas e possibilidades.
          </small>
        </aside>
      </div>
    </>
  );
}
