import { Head, Link } from '@inertiajs/react';
import type { Pagination, Listing, Area } from '../types';
import { conditionLabels } from '../types';
import { ListingCard, Pager, Empty, Field } from '../components/common';
import { Button } from '../components/ui/button';
export default function Marketplace({
  listings,
  areas,
  filters,
  mine = false,
}: {
  listings: Pagination<Listing>;
  areas: Area[];
  filters: Record<string, string>;
  mine?: boolean;
}) {
  return (
    <div className="public-container">
      <Head title={mine ? 'Meus anúncios' : 'Sebo acadêmico'} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">O conhecimento continua circulando</span>
          <h1>{mine ? 'Meus anúncios' : 'Sebo acadêmico'}</h1>
          <p>
            Livros que já fizeram parte de uma história, prontos para a próxima.
          </p>
        </div>
        <Button asChild>
          <Link href="/anuncios/criar">Anunciar livro</Link>
        </Button>
      </div>
      <p className="notice">
        Classificados gratuitos. O Phronesis não processa pagamentos nem oferece
        garantia financeira sobre negociações externas. Combine os detalhes
        diretamente com o vendedor.
      </p>
      {!mine && (
        <form action="/sebo" className="filters">
          <Field label="Livro ou autor">
            <input name="q" defaultValue={filters.q} />
          </Field>
          <Field label="Área">
            <select name="area" defaultValue={filters.area}>
              <option value="">Todas</option>
              {areas.map((a) => (
                <option value={a.id} key={a.id}>
                  {a.name}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Conservação">
            <select name="condition" defaultValue={filters.condition}>
              <option value="">Todas</option>
              {Object.entries(conditionLabels).map(([v, l]) => (
                <option value={v} key={v}>
                  {l}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Cidade">
            <input name="city" defaultValue={filters.city} />
          </Field>
          <Field label="Preço máximo (R$)">
            <input
              type="number"
              name="max_price"
              min="0"
              defaultValue={filters.max_price}
            />
          </Field>
          <Button>Filtrar</Button>
        </form>
      )}
      <div className="listing-grid">
        {listings.data.map((l) => (
          <ListingCard key={l.id} listing={l} />
        ))}
      </div>
      {!listings.data.length && <Empty>Nenhum anúncio encontrado.</Empty>}
      <Pager page={listings} />
    </div>
  );
}
