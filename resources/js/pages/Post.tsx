import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { Post as PostType, Comment, Pagination, Shared } from '../types';
import { typeLabels, date } from '../types';
import { Content } from '../components/Content';
import {
  Avatar,
  Errors,
  Field,
  Pager,
  ReportButton,
  Empty,
} from '../components/common';
import { Button } from '../components/ui/button';
export default function Post({
  post,
  comments,
  canEdit,
  canModerate,
  useful,
  saved,
}: {
  post: PostType;
  comments: Pagination<Comment>;
  canEdit: boolean;
  canModerate: boolean;
  useful: boolean;
  saved: boolean;
}) {
  const { auth } = usePage<Shared>().props;
  const form = useForm({ body: '', parent_id: null as number | null });
  const [copied, setCopied] = useState(false);
  return (
    <article className="public-container narrow">
      <Head title={post.title} />
      <span className="eyebrow">
        {post.community ? (
          <Link href={'/comunidades/' + post.community.slug}>
            {post.community.name}
          </Link>
        ) : (
          typeLabels[post.type]
        )}
      </span>
      <span className="badge">
        {typeLabels[post.type]} ·{' '}
        {post.status === 'published'
          ? 'Publicado'
          : post.status === 'draft'
            ? 'Rascunho'
            : 'Arquivado'}
      </span>
      <h1 className="article-title">{post.title}</h1>
      {post.summary && (
        <p className="muted" style={{ fontSize: 16 }}>
          {post.summary}
        </p>
      )}
      <div className="post-meta article-meta">
        <Avatar name={post.author.name} />
        <div>
          <Link href={'/perfil/' + post.author.username}>
            {post.author.name}
          </Link>
          <small>
            {date(post.created_at)} · {post.area?.name}
          </small>
        </div>
      </div>
      <Content document={post.content} />
      {post.references && post.references.length > 0 && (
        <section className="panel" style={{ marginTop: 30 }}>
          <h2>Referências</h2>
          {post.references.map((r, i) => (
            <p key={r.id ?? i} style={{ marginTop: 15, fontSize: 12 }}>
              {r.author}. <strong>{r.title}</strong>. {r.publisher} {r.year}.{' '}
              {r.doi && 'DOI: ' + r.doi}{' '}
              {r.url && (
                <a
                  href={r.url}
                  target="_blank"
                  rel="noopener noreferrer nofollow"
                >
                  Acessar fonte
                </a>
              )}{' '}
              <button
                className="text-button"
                onClick={() =>
                  void navigator.clipboard
                    .writeText(
                      r.author +
                        '. ' +
                        r.title +
                        '. ' +
                        (r.publisher ?? '') +
                        ' ' +
                        (r.year ?? ''),
                    )
                    .then(() => setCopied(true))
                }
              >
                Copiar referência
              </button>
            </p>
          ))}
          <small>Formatação básica, sem certificação ABNT.</small>
        </section>
      )}
      {post.attachments && post.attachments.length > 0 && (
        <section className="panel" style={{ marginTop: 20 }}>
          <h2>Materiais anexados</h2>
          {post.attachments.map((a) => (
            <p key={a.id}>
              <a className="text-button" href={'/anexos/' + a.id}>
                {a.name}
              </a>
            </p>
          ))}
        </section>
      )}
      <div className="actions">
        {auth.user && (
          <>
            <Button
              variant={useful ? 'default' : 'outline'}
              onClick={() =>
                router.post(
                  '/publicacoes/' + post.id + '/util',
                  {},
                  { preserveScroll: true },
                )
              }
            >
              {useful ? 'Contribuição reconhecida' : 'Contribuição útil'} ·{' '}
              {post.reactions_count}
            </Button>
            <Button
              variant="outline"
              onClick={() =>
                router.post(
                  '/publicacoes/' + post.id + '/salvar',
                  {},
                  { preserveScroll: true },
                )
              }
            >
              {saved ? 'Remover dos salvos' : 'Salvar'}
            </Button>
          </>
        )}
        <Button
          variant="outline"
          onClick={() =>
            void navigator.clipboard
              .writeText(window.location.href)
              .then(() => setCopied(true))
              .catch(() => setCopied(false))
          }
        >
          {copied ? 'Copiado' : 'Copiar link'}
        </Button>
        {canModerate && (
          <Button
            variant="outline"
            onClick={() =>
              router.post(
                '/publicacoes/' + post.id + '/fixar',
                {},
                { preserveScroll: true },
              )
            }
          >
            {post.pinned ? 'Desafixar' : 'Fixar na comunidade'}
          </Button>
        )}
        {canEdit && (
          <Button asChild variant="outline">
            <Link href={'/publicacoes/' + post.id + '/editar'}>
              Editar publicação
            </Link>
          </Button>
        )}
        {auth.user && <ReportButton type="post" id={post.id} />}
      </div>
      <section style={{ marginTop: 45 }}>
        <h2>O diálogo continua</h2>
        <p className="muted" style={{ margin: '12px 0 22px' }}>
          Respostas aceitas refletem a escolha do autor e não representam
          validação científica.
        </p>
        {comments.data.map((c) => (
          <CommentRow
            key={c.id}
            comment={c}
            authorId={post.author.id}
            type={post.type}
            reply={() => {
              form.setData('parent_id', c.id);
              document.getElementById('comment-body')?.focus();
            }}
          />
        ))}
        {!comments.data.length && (
          <Empty>Seja a primeira pessoa a contribuir com esta conversa.</Empty>
        )}
        <Pager page={comments} />
        {auth.user && post.status === 'published' ? (
          <form
            className="panel"
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/publicacoes/' + post.id + '/comentarios', {
                preserveScroll: true,
                onSuccess: () => form.reset(),
              });
            }}
          >
            <Errors errors={form.errors} />
            {form.data.parent_id && (
              <p>
                Respondendo ao comentário #{form.data.parent_id}{' '}
                <button
                  type="button"
                  className="text-button"
                  onClick={() => form.setData('parent_id', null)}
                >
                  Cancelar resposta
                </button>
              </p>
            )}
            <Field label="Sua contribuição">
              <textarea
                id="comment-body"
                required
                minLength={2}
                value={form.data.body}
                onChange={(e) => form.setData('body', e.target.value)}
                placeholder="Acrescente uma perspectiva ao diálogo…"
              />
            </Field>
            <Button disabled={form.processing}>Publicar comentário</Button>
          </form>
        ) : (
          !auth.user && (
            <p className="notice">
              <Link href="/entrar">Entre na sua conta</Link> para participar.
            </p>
          )
        )}
      </section>
    </article>
  );
}
function CommentRow({
  comment,
  authorId,
  type,
  reply,
}: {
  comment: Comment;
  authorId: number;
  type: string;
  reply: () => void;
}) {
  const { auth } = usePage<Shared>().props;
  const [editing, setEditing] = useState(false);
  const form = useForm({ body: comment.body });
  return (
    <article className={'comment ' + (comment.parent_id ? 'reply' : '')}>
      <div className="post-meta">
        <Avatar name={comment.author.name} />
        <div>
          <Link href={'/perfil/' + comment.author.username}>
            {comment.author.name}
          </Link>
          <small>
            {date(comment.created_at)}{' '}
            {comment.created_at !== comment.updated_at && '· editado'}{' '}
            {comment.parent_id && '· resposta a #' + comment.parent_id}
          </small>
        </div>
      </div>
      {comment.accepted && (
        <p className="accepted">Resposta aceita pelo autor</p>
      )}
      {editing ? (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            form.put('/comentarios/' + comment.id, {
              preserveScroll: true,
              onSuccess: () => setEditing(false),
            });
          }}
        >
          <Errors errors={form.errors} />
          <Field label="Editar comentário">
            <textarea
              value={form.data.body}
              onChange={(e) => form.setData('body', e.target.value)}
            />
          </Field>
          <Button disabled={form.processing}>Salvar edição</Button>
          <button type="button" onClick={() => setEditing(false)}>
            Cancelar
          </button>
        </form>
      ) : (
        <p className="comment-body">{comment.body}</p>
      )}
      {auth.user && (
        <div className="actions">
          <button className="text-button" onClick={reply}>
            Responder
          </button>
          <button
            className="text-button"
            onClick={() =>
              router.post(
                '/comentarios/' + comment.id + '/util',
                {},
                { preserveScroll: true },
              )
            }
          >
            Útil · {comment.reactions_count}
          </button>
          {auth.user.id === comment.user_id && (
            <button
              className="text-button"
              onClick={() => setEditing(!editing)}
            >
              Editar
            </button>
          )}
          {auth.user.id === authorId &&
            type === 'discussion' &&
            !comment.accepted && (
              <button
                className="text-button"
                onClick={() =>
                  router.post(
                    '/comentarios/' + comment.id + '/aceitar',
                    {},
                    { preserveScroll: true },
                  )
                }
              >
                Aceitar resposta
              </button>
            )}
          <ReportButton type="comment" id={comment.id} />
        </div>
      )}
    </article>
  );
}
