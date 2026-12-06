import { Head, Link, useForm } from '@inertiajs/react';
import type { Area, Community, Pagination } from '../types';
import { Errors, Field, Pager } from '../components/common';
import { Button } from '../components/ui/button';
import { AdminNav } from './Admin';

type Pair = {
  source: Pick<Community, 'id' | 'name' | 'slug'>;
  target: Pick<Community, 'id' | 'name' | 'slug'>;
  area: Area;
  reason: string;
};
function Equivalence({ pair }: { pair: Pair }) {
  const form = useForm({
    source_id: pair.source.id,
    target_id: pair.target.id,
    reason: pair.reason,
  });
  return (
    <form
      className="panel"
      onSubmit={(event) => {
        event.preventDefault();
        if (
          window.confirm(
            `Reunir ${pair.source.name} em ${pair.target.name}? Membros, moderadores e publicações serão transferidos; o endereço antigo continuará funcionando.`,
          )
        )
          form.post('/admin/revisao-comunidades/reunir');
      }}
    >
      <h3>
        {pair.source.name} → {pair.target.name}
      </h3>
      <p>Área proposta: {pair.area.name}</p>
      <p className="muted">
        Esta decisão reúne o tema da comunidade. Não declara equivalência de
        cursos ou diplomas.
      </p>
      <Errors errors={form.errors} />
      <Field label={'Justificativa para reunir ' + pair.source.name}>
        <textarea
          required
          minLength={10}
          maxLength={1000}
          value={form.data.reason}
          onChange={(event) => form.setData('reason', event.target.value)}
        />
      </Field>
      <Button disabled={form.processing}>Reunir comunidades</Button>
    </form>
  );
}
function AreaReview({
  community,
  areas,
}: {
  community: Community;
  areas: Area[];
}) {
  const form = useForm({
    academic_area_id: String(community.area?.id ?? ''),
    reason: '',
  });
  return (
    <article className="panel">
      <h3>
        <Link className="text-button" href={'/comunidades/' + community.slug}>
          {community.name}
        </Link>
      </h3>
      <p>
        {community.members_count} membros · {community.area?.name}
      </p>
      <form
        onSubmit={(event) => {
          event.preventDefault();
          form.post(`/admin/revisao-comunidades/${community.id}/area`, {
            onSuccess: () => form.reset('reason'),
          });
        }}
      >
        <Errors errors={form.errors} />
        <Field label={'Área de ' + community.name}>
          <select
            required
            value={form.data.academic_area_id}
            onChange={(event) =>
              form.setData('academic_area_id', event.target.value)
            }
          >
            {areas.map((area) => (
              <option value={area.id} key={area.id}>
                {area.name}
              </option>
            ))}
          </select>
        </Field>
        <Field label={'Motivo da revisão de ' + community.name}>
          <input
            required
            minLength={10}
            maxLength={1000}
            value={form.data.reason}
            onChange={(event) => form.setData('reason', event.target.value)}
          />
        </Field>
        <Button variant="outline" disabled={form.processing}>
          Salvar área acadêmica
        </Button>
      </form>
      <p>
        <Link
          className="text-button"
          href={`/comunidades/${community.id}/gestao`}
        >
          Gerenciar regras e responsáveis
        </Link>
      </p>
    </article>
  );
}
export default function CommunityCatalogReview({
  communities,
  areas,
  pairs,
  filters,
}: {
  communities: Pagination<Community>;
  areas: Area[];
  pairs: Pair[];
  filters: { q?: string };
}) {
  return (
    <div>
      <Head title="Revisão das comunidades" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Organização do catálogo</span>
          <h1>Revisão das comunidades</h1>
          <p>
            Revise nomes equivalentes, áreas e equipes. As alterações ficam
            registradas na auditoria.
          </p>
        </div>
      </div>
      <AdminNav />
      <h2>Equivalências revisadas</h2>
      {pairs.length ? (
        <div className="catalog-review-grid">
          {pairs.map((pair) => (
            <Equivalence key={pair.source.id} pair={pair} />
          ))}
        </div>
      ) : (
        <p className="panel">Nenhuma equivalência revisada pendente.</p>
      )}
      <h2>Áreas e responsáveis</h2>
      <form className="filters" action="/admin/revisao-comunidades">
        <Field label="Pesquisar comunidade para revisão">
          <input name="q" defaultValue={filters.q} maxLength={100} />
        </Field>
        <Button>Pesquisar</Button>
      </form>
      <p className="muted">{communities.total} comunidades encontradas</p>
      <div className="catalog-review-grid">
        {communities.data.map((community) => (
          <AreaReview key={community.id} community={community} areas={areas} />
        ))}
      </div>
      <Pager page={communities} preserveScroll={false} />
    </div>
  );
}
