import { Head, useForm } from '@inertiajs/react';
import type { Community, User, Pagination } from '../types';
import { AdminNav } from './Admin';
import { Field, Errors, Pager } from '../components/common';
import { Button } from '../components/ui/button';
export default function AdminSettings({
  settings,
  requests,
  communities,
  users,
  moderators,
}: {
  settings: Record<string, string>;
  requests: Pagination<{
    id: number;
    name: string;
    description: string;
    status: string;
  }>;
  communities: Community[];
  users: User[];
  moderators: { community_id: number; user_id: number }[];
}) {
  const form = useForm({
    support_email: settings.support_email ?? '',
    community_request_id: '',
    request_status: 'approved',
    community_id: '',
    moderator_id: '',
    remove_moderator: false,
  });
  return (
    <>
      <Head title="Configurações administrativas" />
      <h1 style={{ marginBottom: 25 }}>Configurações</h1>
      <AdminNav />
      <form
        className="panel"
        onSubmit={(e) => {
          e.preventDefault();
          form.post('/admin/configuracoes');
        }}
      >
        <Errors errors={form.errors} />
        <Field label="E-mail de suporte">
          <input
            type="email"
            required
            value={form.data.support_email}
            onChange={(e) => form.setData('support_email', e.target.value)}
          />
        </Field>
        <h2 style={{ margin: '20px 0' }}>Atribuir ou remover moderador</h2>
        <div className="form-grid">
          <Field label="Comunidade">
            <select
              value={form.data.community_id}
              onChange={(e) => form.setData('community_id', e.target.value)}
            >
              <option value="">Nenhuma alteração</option>
              {communities.map((c) => (
                <option value={c.id} key={c.id}>
                  {c.name}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Moderador">
            <select
              value={form.data.moderator_id}
              onChange={(e) => form.setData('moderator_id', e.target.value)}
            >
              <option value="">Selecione</option>
              {users.map((u) => (
                <option value={u.id} key={u.id}>
                  {u.name}
                </option>
              ))}
            </select>
          </Field>
        </div>
        <label className="check">
          <input
            type="checkbox"
            checked={form.data.remove_moderator}
            onChange={(e) => form.setData('remove_moderator', e.target.checked)}
          />
          Remover vínculo selecionado
        </label>
        <h2 style={{ margin: '20px 0' }}>Solicitações de comunidade</h2>
        <Field label="Solicitação">
          <select
            value={form.data.community_request_id}
            onChange={(e) =>
              form.setData('community_request_id', e.target.value)
            }
          >
            <option value="">Nenhuma alteração</option>
            {requests.data.map((r) => (
              <option value={r.id} key={r.id}>
                #{r.id} · {r.name} · {r.status}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Decisão">
          <select
            value={form.data.request_status}
            onChange={(e) => form.setData('request_status', e.target.value)}
          >
            <option value="approved">Aprovar proposta</option>
            <option value="rejected">Recusar proposta</option>
          </select>
        </Field>
        <p className="muted">
          Após aprovar, cadastre a comunidade na área Comunidades.
        </p>
        <Button disabled={form.processing}>Salvar configurações</Button>
      </form>
      <section className="panel">
        <h2>Moderadores atribuídos</h2>
        {moderators.map((m) => (
          <p key={m.community_id + ':' + m.user_id}>
            {communities.find((c) => c.id === m.community_id)?.name} ·{' '}
            {users.find((u) => u.id === m.user_id)?.name}
          </p>
        ))}
      </section>
      {requests.data.map((r) => (
        <article className="panel" key={r.id}>
          <h3>{r.name}</h3>
          <p>{r.description}</p>
          <small>{r.status}</small>
        </article>
      ))}
      <Pager page={requests} />
    </>
  );
}
