import { Head, Link, router } from '@inertiajs/react';
import type { Pagination } from '../types';
import { Pager, Empty } from '../components/common';
import { Button } from '../components/ui/button';
interface Notification {
  id: string;
  data: { message: string; url: string };
  read_at: string | null;
  created_at: string;
}
export default function Notifications({
  notifications,
}: {
  notifications: Pagination<Notification>;
}) {
  return (
    <div className="narrow">
      <Head title="Notificações" />
      <div className="page-heading">
        <h1>Notificações</h1>
        <Button
          variant="outline"
          onClick={() => router.post('/notificacoes/ler-todas')}
        >
          Marcar todas como lidas
        </Button>
      </div>
      {notifications.data.map((n) => (
        <article key={n.id} className="panel">
          <small>
            {new Date(n.created_at).toLocaleString('pt-BR')} ·{' '}
            {n.read_at ? 'Lida' : 'Não lida'}
          </small>
          <p style={{ margin: '12px 0' }}>{n.data.message}</p>
          <div className="actions">
            <Link className="text-button" href={n.data.url}>
              Acessar conteúdo →
            </Link>
            {!n.read_at && (
              <button
                className="text-button"
                onClick={() =>
                  router.post(
                    '/notificacoes/' + n.id + '/ler',
                    {},
                    { preserveScroll: true },
                  )
                }
              >
                Marcar como lida
              </button>
            )}
          </div>
        </article>
      ))}
      {!notifications.data.length && (
        <Empty>As novidades da comunidade aparecerão aqui.</Empty>
      )}
      <Pager page={notifications} />
    </div>
  );
}
