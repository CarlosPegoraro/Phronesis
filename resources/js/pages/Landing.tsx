import { Head, Link } from '@inertiajs/react';
import {
  ArrowUpRight,
  Users,
  BookOpen,
  MessagesSquare,
  Landmark,
} from 'lucide-react';
import type { Community, Post, Listing } from '../types';
import { Button } from '../components/ui/button';
import { PostCard, ListingCard, Empty } from '../components/common';
export default function Landing({
  communities,
  posts,
  notes,
  listings,
}: {
  communities: Community[];
  posts: Post[];
  notes: Post[];
  listings: Listing[];
}) {
  return (
    <>
      <Head title="Ideias que encontram outras ideias" />
      <nav className="landing-nav" aria-label="Navegação do projeto">
        <Link href="/sobre">Sobre o projeto</Link>
        <Link href="/comunidades">Comunidades</Link>
        <Link href="/estudos">Estudos</Link>
        <Link href="/sebo">Sebo</Link>
      </nav>
      <section className="hero">
        <div>
          <span className="eyebrow">O conhecimento é um encontro</span>
          <h1>
            Ideias que encontram
            <br />
            <em>outras ideias.</em>
          </h1>
          <p>
            Um espaço dedicado ao conhecimento, à reflexão crítica e à
            construção coletiva de novas perspectivas.
          </p>
          <div className="actions">
            <Button asChild>
              <Link href="/cadastro">
                Faça parte do Phronesis <ArrowUpRight size={16} />
              </Link>
            </Button>
            <Button asChild variant="outline">
              <Link href="/comunidades">Conheça a comunidade</Link>
            </Button>
          </div>
          <small style={{ display: 'block', marginTop: 23 }}>
            Livre para aprender. Aberto para compartilhar.
          </small>
        </div>
        <div className="hero-art" aria-hidden="true">
          <img src="/logo.svg" alt="" />
        </div>
      </section>
      <section className="landing-section philosophy">
        <div>
          <span className="eyebrow">Nossa filosofia</span>
          <h2 style={{ fontSize: 42 }}>
            O saber floresce
            <br />
            quando é compartilhado.
          </h2>
        </div>
        <p>
          Da ágora grega às universidades de hoje, o diálogo transforma a
          maneira como compreendemos o mundo. Phronesis é sabedoria prática:
          conhecimento que ganha sentido na troca, na escuta e na reflexão.
        </p>
      </section>
      <section className="landing-section">
        <div className="section-heading">
          <div>
            <span className="eyebrow">Um lugar para construir</span>
            <h2>Muitas perspectivas. Um espaço comum.</h2>
          </div>
        </div>
        <div className="module-grid">
          <article>
            <MessagesSquare />
            <h3>Dialogue com profundidade</h3>
            <p>
              Encontre comunidades, faça perguntas e contribua para debates
              escritos sobre o que você estuda.
            </p>
            <Link className="text-button" href="/comunidades">
              Explorar comunidades →
            </Link>
          </article>
          <article>
            <BookOpen />
            <h3>Compartilhe descobertas</h3>
            <p>
              Organize notas, resenhas, fórmulas e referências. Torne o seu
              aprendizado parte de uma construção coletiva.
            </p>
            <Link className="text-button" href="/estudos">
              Conhecer os estudos →
            </Link>
          </article>
          <article>
            <Landmark />
            <h3>Faça o saber circular</h3>
            <p>
              Dê um novo capítulo aos seus livros. Encontre exemplares e negocie
              diretamente com outros leitores.
            </p>
            <Link className="text-button" href="/sebo">
              Visitar o sebo →
            </Link>
          </article>
        </div>
      </section>
      <section className="landing-section">
        <div className="section-heading">
          <div>
            <span className="eyebrow">Encontre seus pares</span>
            <h2>Comunidades em diálogo</h2>
          </div>
          <Link href="/comunidades">Ver todas →</Link>
        </div>
        <div className="community-grid">
          {communities.map((c) => (
            <Link
              className="community-card"
              key={c.id}
              href={'/comunidades/' + c.slug}
            >
              <Users />
              <h2>{c.name}</h2>
              <p>{c.description}</p>
              <small>
                {c.members_count} membros · {c.area?.name}
              </small>
            </Link>
          ))}
        </div>
        {communities.length === 0 && (
          <Empty>As primeiras comunidades serão apresentadas aqui.</Empty>
        )}
      </section>
      <section className="landing-section">
        <div className="section-heading">
          <h2>Ideias em movimento</h2>
          <Link href="/pesquisa">Explorar debates →</Link>
        </div>
        {posts.map((p) => (
          <PostCard key={p.id} post={p} />
        ))}
        {posts.length === 0 && <Empty />}
      </section>
      <section className="landing-section">
        <div className="section-heading">
          <h2>Cadernos abertos</h2>
          <Link href="/estudos">Todos os estudos →</Link>
        </div>
        {notes.map((p) => (
          <PostCard key={p.id} post={p} />
        ))}
        {notes.length === 0 && <Empty />}
      </section>
      <section className="landing-section">
        <div className="section-heading">
          <h2>Livros em busca de novos leitores</h2>
          <Link href="/sebo">Ir ao sebo →</Link>
        </div>
        <div className="listing-grid">
          {listings.map((l) => (
            <ListingCard key={l.id} listing={l} />
          ))}
        </div>
        {listings.length === 0 && <Empty>Nenhum livro anunciado ainda.</Empty>}
      </section>
      <section className="cta">
        <span className="eyebrow" style={{ justifyContent: 'center' }}>
          O próximo encontro começa com você
        </span>
        <h2>Há uma comunidade para suas ideias.</h2>
        <p>Traga suas perguntas, suas leituras e sua vontade de aprender.</p>
        <Button asChild>
          <Link href="/cadastro">
            Criar minha conta gratuita <ArrowUpRight size={16} />
          </Link>
        </Button>
      </section>
    </>
  );
}
