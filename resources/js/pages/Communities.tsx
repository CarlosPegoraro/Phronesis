import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Users } from 'lucide-react';
import type { Area, Community, Pagination, Shared } from '../types';
import { Field, Errors, Empty, Pager } from '../components/common';
import { Button } from '../components/ui/button';
export default function Communities({
  communities,
  areas,
  filters,
}: {
  communities: Pagination<Community>;
  areas: Area[];
  filters: { q?: string; area?: string; per_page: number };
}) {
  const { auth } = usePage<Shared>().props;
  const form = useForm({ name: '', description: '' });
  return (
    <div className="public-container">
      <Head title="Comunidades" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Encontre seus pares</span>
          <h1>Comunidades</h1>
          <p>
            Conhecimento cresce quando diferentes perspectivas se encontram.
          </p>
        </div>
      </div>
      <form className="filters" action="/comunidades">
        <Field label="Pesquisar comunidade">
          <input
            name="q"
            defaultValue={filters.q}
            placeholder="Nome da comunidade"
          />
        </Field>
        <Field label="Área acadêmica">
          <select name="area" defaultValue={filters.area}>
            <option value="">Todas as áreas</option>
            {areas.map((a) => (
              <option value={a.id} key={a.id}>
                {a.name}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Comunidades por página">
          <select name="per_page" defaultValue={filters.per_page}>
            {[12, 24, 48].map((size) => (
              <option key={size} value={size}>{size} por página</option>
            ))}
          </select>
        </Field>
        <Button>Filtrar</Button>
      </form>
      <div className="community-results" role="status">
        <p>
          {communities.total > 0
            ? `Exibindo ${communities.from}–${communities.to} de ${communities.total} comunidades`
            : 'Nenhuma comunidade encontrada'}
        </p>
        <p>Ordem alfabética (A–Z) · Página {communities.current_page} de {communities.last_page}</p>
      </div>
      <Pager page={communities} preserveScroll={false} />
      <div className="community-grid">
        {communities.data.map((c) => (
          <Link
            className="community-card"
            key={c.id}
            href={'/comunidades/' + c.slug}
          >
            <Users />
            <h2>{c.name}</h2>
            <p>{c.description}</p>
            <small>
              {c.area?.name} · {c.members_count} membros
            </small>
            <span className="text-button">Conhecer comunidade →</span>
          </Link>
        ))}
      </div>
      {!communities.data.length && (
        <Empty>Nenhuma comunidade encontrada para estes filtros.</Empty>
      )}
      <Pager page={communities} preserveScroll={false} />
      {auth.user && (
        <details className="panel" style={{ marginTop: 30 }}>
          <summary>Não encontrou seu tema? Solicite uma comunidade.</summary>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/solicitar-comunidade', {
                onSuccess: () => form.reset(),
              });
            }}
          >
            <Errors errors={form.errors} />
            <Field label="Nome sugerido">
              <input
                required
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
              />
            </Field>
            <Field label="Proposta da comunidade">
              <textarea
                required
                minLength={20}
                value={form.data.description}
                onChange={(e) => form.setData('description', e.target.value)}
              />
            </Field>
            <Button disabled={form.processing}>Enviar solicitação</Button>
          </form>
        </details>
      )}
    </div>
  );
}
