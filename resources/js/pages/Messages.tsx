import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import type { User, Pagination, Shared } from '../types';
import {
  Errors,
  Field,
  Empty,
  Pager,
  ReportButton,
} from '../components/common';
import { Button } from '../components/ui/button';
interface Conversation {
  id: number;
  participants: User[];
  unread_count: number;
  listing?: { book: { title: string } };
}
interface Message {
  id: number;
  body: string;
  user_id: number;
  author: User;
  created_at: string;
}
export default function Messages({
  conversations,
  conversation,
  messages,
  canSend,
}: {
  conversations: Pagination<Conversation>;
  conversation: Conversation | null;
  messages: Pagination<Message> | null;
  canSend: boolean;
}) {
  const { auth } = usePage<Shared>().props;
  const form = useForm({ body: '' });
  useEffect(() => {
    if (!conversation) return;
    const timer = window.setInterval(() => {
      if (!document.hidden)
        router.reload({ only: ['messages', 'conversations', 'auth'] });
    }, 15000);
    return () => window.clearInterval(timer);
  }, [conversation]);
  return (
    <>
      <Head title="Mensagens" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Conversas que aproximam</span>
          <h1>Mensagens</h1>
          <p>
            Conversas privadas. Atualização a cada 15 segundos enquanto esta
            página estiver visível.
          </p>
        </div>
      </div>
      <div className="message-layout">
        <aside className="panel conversation-list">
          {conversations.data.map((c) => (
            <Link key={c.id} href={'/mensagens/' + c.id}>
              {c.participants
                .filter((u) => u.id !== auth.user?.id)
                .map((u) => u.name)
                .join(', ')}
              {c.unread_count > 0 && (
                <span className="badge">{c.unread_count} novas</span>
              )}
              <small style={{ display: 'block' }}>
                {c.listing?.book.title ?? 'Conversa direta'}
              </small>
            </Link>
          ))}
          {!conversations.data.length && (
            <p className="muted">
              Comece uma conversa pelo perfil de alguém ou por um anúncio.
            </p>
          )}
          <Pager page={conversations} />
        </aside>
        <section className="panel">
          {conversation && messages ? (
            <>
              <h2>
                {conversation.participants
                  .filter((u) => u.id !== auth.user?.id)
                  .map((u) => u.name)
                  .join(', ')}
              </h2>
              {conversation.listing && (
                <p className="muted">
                  Sobre: {conversation.listing.book.title}
                </p>
              )}
              <div className="messages">
                {messages.data.map((m) => (
                  <article
                    className={
                      'message ' + (m.user_id === auth.user?.id ? 'mine' : '')
                    }
                    key={m.id}
                  >
                    <p>{m.body}</p>
                    <small>
                      {m.author.name} ·{' '}
                      {new Date(m.created_at).toLocaleString('pt-BR')}
                    </small>
                    {m.user_id !== auth.user?.id && (
                      <ReportButton type="message" id={m.id} />
                    )}
                  </article>
                ))}
              </div>
              <Pager page={messages} />
              {canSend ? (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/mensagens/' + conversation.id, {
                      preserveScroll: true,
                      onSuccess: () => form.reset(),
                    });
                  }}
                >
                  <Errors errors={form.errors} />
                  <Field label="Sua mensagem">
                    <textarea
                      required
                      maxLength={5000}
                      value={form.data.body}
                      onChange={(e) => form.setData('body', e.target.value)}
                      placeholder="Escreva sua mensagem…"
                    />
                  </Field>
                  <Button disabled={form.processing}>Enviar mensagem</Button>
                </form>
              ) : (
                <p className="notice">
                  O envio não está disponível nesta conversa.
                </p>
              )}
            </>
          ) : (
            <Empty>Selecione uma conversa para ler e responder.</Empty>
          )}
        </section>
      </div>
    </>
  );
}
