import { Head, Link, router, usePage } from '@inertiajs/react';
import type {
  Community as CommunityType,
  Post,
  Pagination,
  User,
  Shared,
} from '../types';
import { PostCard, Pager, Empty } from '../components/common';
import { Button } from '../components/ui/button';
export default function Community({
  community,
  posts,
  joined,
  members,
  type,
  moderators,
  canManage,
}: {
  community: CommunityType;
  posts: Pagination<Post>;
  joined: boolean;
  members: Pagination<User>;
  type: string;
  moderators: User[];
  canManage: boolean;
}) {
  const { auth } = usePage<Shared>().props;
  return (
    <div className="public-container">
      <Head title={community.name} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">{community.area?.name}</span>
          <h1>{community.name}</h1>
          <p>{community.members_count} membros · Comunidade pública</p>
        </div>
        {auth.user ? (
          <Button
            variant={joined ? 'outline' : 'default'}
            onClick={() =>
              joined
                ? router.delete('/comunidades/' + community.id + '/ingressar')
                : router.post('/comunidades/' + community.id + '/ingressar')
            }
          >
            {joined ? 'Sair da comunidade' : 'Ingressar'}
          </Button>
        ) : (
          <Button asChild>
            <Link href="/entrar">Entrar para participar</Link>
          </Button>
        )}
      </div>
      <p className="panel">{community.description}</p>
      {canManage && (
        <p className="panel">
          <Link
            className="text-button"
            href={'/comunidades/' + community.id + '/gestao'}
          >
            Gerenciar regras e moderação
          </Link>
        </p>
      )}
      {community.rules && (
        <section className="panel" aria-label="Regras da comunidade">
          <h2>Regras da comunidade</h2>
          <p style={{ whiteSpace: 'pre-wrap' }}>{community.rules}</p>
        </section>
      )}
      <section className="panel" aria-label="Equipe de moderação">
        <h2>Equipe de moderação</h2>
        {moderators.length ? (
          moderators.map((moderator) => (
            <p key={moderator.id}>
              <Link
                className="text-button"
                href={'/perfil/' + moderator.username}
              >
                {moderator.name}
              </Link>
            </p>
          ))
        ) : (
          <p className="muted">
            A administração acompanha as denúncias desta comunidade. Nenhum
            moderador local com perfil público está disponível. Use a opção
            Denunciar nas publicações para solicitar uma revisão.
          </p>
        )}
      </section>
      <nav className="tabs">
        {[
          ['', 'Todas'],
          ['discussion', 'Discussões'],
          ['study_note', 'Estudos'],
          ['review', 'Resenhas'],
          ['reference_share', 'Referências'],
        ].map(([v, l]) => (
          <Link
            className={type === v ? 'active' : ''}
            key={v}
            href={'/comunidades/' + community.slug + '?type=' + v}
          >
            {l}
          </Link>
        ))}
      </nav>
      {posts.data.map((p) => (
        <PostCard key={p.id} post={p} />
      ))}
      {!posts.data.length && (
        <Empty>Esta comunidade está aberta às primeiras contribuições.</Empty>
      )}
      <Pager page={posts} />
      <details className="panel">
        <summary>Membros com perfil pesquisável</summary>
        {members.data.map((u) => (
          <p key={u.id}>
            <Link className="text-button" href={'/perfil/' + u.username}>
              {u.name}
            </Link>
          </p>
        ))}
        <Pager page={members} />
      </details>
    </div>
  );
}
