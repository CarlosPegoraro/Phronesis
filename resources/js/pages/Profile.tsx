import { Head, Link, router, usePage } from '@inertiajs/react';
import type {
  User,
  Post,
  Listing,
  Pagination,
  Community,
  Area,
  Shared,
} from '../types';
import { date } from '../types';
import {
  Avatar,
  PostCard,
  ListingCard,
  Pager,
  ReportButton,
  Empty,
} from '../components/common';
import { Button } from '../components/ui/button';
export default function Profile({
  profile,
  posts,
  listings,
  communities,
  interests,
  stats,
  following,
  tab,
}: {
  profile: User;
  posts: Pagination<Post>;
  listings: Pagination<Listing>;
  communities: Community[];
  interests: Area[];
  stats: { posts: number; useful: number; accepted: number };
  following: boolean;
  tab: string;
}) {
  const { auth } = usePage<Shared>().props;
  return (
    <div className="public-container">
      <Head title={profile.name} />
      <section className="panel">
        <div className="profile-top">
          <Avatar name={profile.name} path={profile.avatar_path} />
          <div>
            <h1>{profile.name}</h1>
            <p className="muted">
              @{profile.username} · Na comunidade desde{' '}
              {date(profile.created_at ?? '')}
            </p>
          </div>
        </div>
        <p className="profile-bio">{profile.bio}</p>
        <p>
          {profile.institution} {profile.course && '· ' + profile.course}
        </p>
        <small>Vínculo acadêmico autodeclarado, sem verificação.</small>
        <p className="muted">
          {profile.education} {profile.location && '· ' + profile.location}
        </p>
        <div className="tags">
          {interests.map((a) => (
            <span key={a.id}>{a.name}</span>
          ))}
        </div>
        <div className="actions">
          {profile.lattes_url && (
            <a
              className="text-button"
              href={profile.lattes_url}
              rel="noopener noreferrer"
              target="_blank"
            >
              Currículo Lattes
            </a>
          )}
          {profile.orcid && (
            <a
              className="text-button"
              href={'https://orcid.org/' + profile.orcid}
              rel="noopener noreferrer"
              target="_blank"
            >
              ORCID
            </a>
          )}
          {profile.website && (
            <a
              className="text-button"
              href={profile.website}
              rel="noopener noreferrer"
              target="_blank"
            >
              Site pessoal
            </a>
          )}
        </div>
        <div className="profile-stats">
          <div>
            <strong>{stats.posts}</strong>
            <small>Publicações</small>
          </div>
          <div>
            <strong>{stats.useful}</strong>
            <small>Contribuições úteis</small>
          </div>
          <div>
            <strong>{stats.accepted}</strong>
            <small>Respostas aceitas</small>
          </div>
        </div>
        {auth.user && auth.user.id !== profile.id && (
          <div className="actions">
            <Button
              onClick={() =>
                router.post('/usuarios/' + profile.id + '/acompanhar')
              }
            >
              {following ? 'Deixar de acompanhar' : 'Acompanhar'}
            </Button>
            <Button
              variant="outline"
              onClick={() => router.post('/conversas', { user_id: profile.id })}
            >
              Enviar mensagem
            </Button>
            <Button
              variant="outline"
              onClick={() => {
                if (
                  window.confirm(
                    'Bloquear este usuário? Vocês não poderão trocar mensagens.',
                  )
                )
                  router.post('/usuarios/' + profile.id + '/bloquear');
              }}
            >
              Bloquear
            </Button>
            <ReportButton type="user" id={profile.id} />
          </div>
        )}
        {auth.user?.id === profile.id && (
          <Button asChild variant="outline">
            <Link href="/configuracoes">Editar perfil</Link>
          </Button>
        )}
      </section>
      <nav className="tabs">
        {[
          ['overview', 'Visão geral'],
          ['posts', 'Publicações'],
          ['study_note', 'Notas de estudo'],
          ['review', 'Resenhas'],
          ['listings', 'Livros anunciados'],
          ['communities', 'Comunidades'],
        ].map(([v, l]) => (
          <Link
            className={tab === v ? 'active' : ''}
            key={v}
            href={'/perfil/' + profile.username + '?tab=' + v}
          >
            {l}
          </Link>
        ))}
      </nav>
      {tab === 'listings' ? (
        <>
          <div className="listing-grid">
            {listings.data.map((l) => (
              <ListingCard key={l.id} listing={l} />
            ))}
          </div>
          <Pager page={listings} />
        </>
      ) : tab === 'communities' ? (
        <div className="community-grid">
          {communities.map((c) => (
            <Link
              className="community-card"
              key={c.id}
              href={'/comunidades/' + c.slug}
            >
              <h2>{c.name}</h2>
              <p>{c.description}</p>
            </Link>
          ))}
        </div>
      ) : (
        <>
          {posts.data.map((p) => (
            <PostCard key={p.id} post={p} />
          ))}
          {!posts.data.length && <Empty />}
          <Pager page={posts} />
        </>
      )}
    </div>
  );
}
