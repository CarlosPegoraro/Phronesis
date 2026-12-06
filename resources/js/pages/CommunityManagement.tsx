import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { Community, User } from '../types';
import { Errors, Field } from '../components/common';
import { Button } from '../components/ui/button';

function RemoveModerator({
  communityId,
  moderator,
}: {
  communityId: number;
  moderator: User;
}) {
  const form = useForm({ user_id: moderator.id, action: 'remove', reason: '' });
  return (
    <form
      className="panel"
      onSubmit={(event) => {
        event.preventDefault();
        form.post(`/comunidades/${communityId}/moderadores`);
      }}
    >
      <h3>
        {moderator.name} <small>@{moderator.username}</small>
      </h3>
      <Errors errors={form.errors} />
      <Field label={'Motivo para remover ' + moderator.name}>
        <input
          required
          minLength={10}
          maxLength={1000}
          value={form.data.reason}
          onChange={(event) => form.setData('reason', event.target.value)}
        />
      </Field>
      <Button variant="outline" disabled={form.processing}>
        Remover da equipe
      </Button>
    </form>
  );
}

export default function CommunityManagement({
  community,
  moderators,
  canAssign,
}: {
  community: Community;
  moderators: User[];
  canAssign: boolean;
}) {
  const form = useForm({
    description: community.description,
    rules: community.rules ?? '',
    reason: '',
  });
  const assignment = useForm({ user_id: '', action: 'assign', reason: '' });
  const [query, setQuery] = useState('');
  const [users, setUsers] = useState<User[]>([]);
  const [searchError, setSearchError] = useState('');
  useEffect(() => {
    if (!canAssign || query.trim().length < 2) return;
    const controller = new AbortController();
    const timer = window.setTimeout(async () => {
      try {
        const response = await fetch(
          `/comunidades/${community.id}/moderadores/candidatos?` +
            new URLSearchParams({ q: query }),
          {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
          },
        );
        if (!response.ok)
          throw new Error('Não foi possível pesquisar a equipe.');
        const data = (await response.json()) as { users: User[] };
        if (!controller.signal.aborted) {
          setUsers(data.users);
          setSearchError('');
        }
      } catch {
        if (!controller.signal.aborted) {
          setUsers([]);
          setSearchError(
            'Não foi possível pesquisar a equipe. Tente novamente.',
          );
        }
      }
    }, 250);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, canAssign, community.id]);
  return (
    <div className="narrow">
      <Head title={'Gestão de ' + community.name} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Cuidado com a comunidade</span>
          <h1>Gestão de {community.name}</h1>
          <Link className="text-button" href={'/comunidades/' + community.slug}>
            Voltar à comunidade
          </Link>
        </div>
      </div>
      <form
        className="panel"
        onSubmit={(event) => {
          event.preventDefault();
          form.put(`/comunidades/${community.id}/gestao`, {
            onSuccess: () => form.reset('reason'),
          });
        }}
      >
        <h2>Descrição e regras</h2>
        <p className="muted">
          As regras são públicas. Registre o motivo de cada alteração para
          manter o histórico da comunidade.
        </p>
        <Errors errors={form.errors} />
        <Field label="Descrição da comunidade">
          <textarea
            required
            minLength={20}
            maxLength={3000}
            value={form.data.description}
            onChange={(event) =>
              form.setData('description', event.target.value)
            }
          />
        </Field>
        <Field label="Regras da comunidade">
          <textarea
            required
            minLength={20}
            maxLength={10000}
            value={form.data.rules}
            onChange={(event) => form.setData('rules', event.target.value)}
          />
        </Field>
        <Field label="Motivo da alteração das regras">
          <input
            required
            minLength={10}
            maxLength={1000}
            value={form.data.reason}
            onChange={(event) => form.setData('reason', event.target.value)}
          />
        </Field>
        <Button disabled={form.processing}>Salvar descrição e regras</Button>
      </form>
      <section className="panel">
        <h2>Equipe responsável</h2>
        <p className="muted">
          Moderadores cuidam apenas das comunidades atribuídas a eles. A
          administração define quem participa da equipe.
        </p>
        {!moderators.length && (
          <p>Nenhum responsável atribuído a esta comunidade.</p>
        )}
        {canAssign
          ? moderators.map((moderator) => (
              <RemoveModerator
                key={moderator.id}
                communityId={community.id}
                moderator={moderator}
              />
            ))
          : moderators.map((moderator) => (
              <p key={moderator.id}>
                {moderator.name} · @{moderator.username}
              </p>
            ))}
      </section>
      {canAssign && (
        <form
          className="panel"
          onSubmit={(event) => {
            event.preventDefault();
            assignment.post(`/comunidades/${community.id}/moderadores`, {
              onSuccess: () => assignment.reset(),
            });
          }}
        >
          <h2>Atribuir responsável</h2>
          <p className="muted">
            Pesquise pelo nome público ou nome de usuário de um moderador ou
            administrador ativo.
          </p>
          <Errors errors={assignment.errors} />
          <Field label="Pesquisar moderador">
            <input
              value={query}
              minLength={2}
              maxLength={100}
              onChange={(event) => {
                setQuery(event.target.value);
                setUsers([]);
                assignment.setData('user_id', '');
              }}
            />
          </Field>
          {searchError && <p role="alert">{searchError}</p>}
          <Field label="Responsável">
            <select
              required
              value={assignment.data.user_id}
              onChange={(event) =>
                assignment.setData('user_id', event.target.value)
              }
            >
              <option value="">Selecione uma pessoa</option>
              {users.map((user) => (
                <option value={user.id} key={user.id}>
                  {user.name} · @{user.username}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Motivo da atribuição">
            <input
              required
              minLength={10}
              maxLength={1000}
              value={assignment.data.reason}
              onChange={(event) =>
                assignment.setData('reason', event.target.value)
              }
            />
          </Field>
          <Button disabled={assignment.processing || !assignment.data.user_id}>
            Atribuir moderador
          </Button>
        </form>
      )}
      {canAssign && (
        <p>
          <Link className="text-button" href="/admin/revisao-comunidades">
            Revisar nomes equivalentes e áreas acadêmicas
          </Link>
        </p>
      )}
    </div>
  );
}
