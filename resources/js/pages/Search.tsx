import { Head, Link } from '@inertiajs/react';
import type { Pagination, Area } from '../types';
import { Field, Pager, Empty } from '../components/common';
import { Button } from '../components/ui/button';
interface Result {
  id: number;
  name?: string;
  title?: string;
  slug?: string;
  username?: string;
  summary?: string;
  description?: string;
  bio?: string;
  book?: { title: string };
}
export default function Search({
  q,
  entity,
  results,
  areas,
  area,
  sort,
}: {
  q: string;
  entity: string;
  results: Pagination<Result> | null;
  areas: Area[];
  area: string;
  sort: string;
}) {
  return (
    <div className="public-container">
      <Head title="Pesquisa" />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Siga sua curiosidade</span>
          <h1>O que você quer descobrir?</h1>
        </div>
      </div>
      <form action="/pesquisa" className="filters">
        <Field label="Pesquisar">
          <input
            name="q"
            defaultValue={q}
            maxLength={100}
            placeholder="Conceitos, pessoas, livros…"
          />
        </Field>
        <Field label="Tipo de conteúdo">
          <select name="entity" defaultValue={entity}>
            {Object.entries({
              posts: 'Publicações e estudos',
              communities: 'Comunidades',
              users: 'Pessoas',
              books: 'Livros e autores',
              listings: 'Anúncios',
            }).map(([v, l]) => (
              <option value={v} key={v}>
                {l}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Área acadêmica">
          <select name="area" defaultValue={area}>
            <option value="">Todas</option>
            {areas.map((a) => (
              <option key={a.id} value={a.id}>
                {a.name}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Ordenação">
          <select name="sort" defaultValue={sort}>
            <option value="recent">Mais recentes</option>
            <option value="title">Ordem alfabética</option>
          </select>
        </Field>
        <Button>Pesquisar</Button>
      </form>
      {results ? (
        <>
          <p className="muted" style={{ marginBottom: 20 }}>
            {results.total} resultados para “{q}”
          </p>
          {results.data.map((r) => (
            <Link
              className="post-card"
              style={{ display: 'block' }}
              key={r.id}
              href={
                entity === 'users'
                  ? '/perfil/' + r.username
                  : entity === 'communities'
                    ? '/comunidades/' + r.slug
                    : entity === 'books'
                      ? '/livros/' + r.slug
                      : entity === 'listings'
                        ? '/sebo/anuncios/' + r.slug
                        : '/publicacoes/' + r.slug
              }
            >
              <h2>
                <Highlight
                  text={r.title ?? r.name ?? r.book?.title ?? ''}
                  term={q}
                />
              </h2>
              <p>{r.summary ?? r.description ?? r.bio}</p>
            </Link>
          ))}
          {!results.data.length && (
            <Empty>Tente outro termo ou amplie os filtros.</Empty>
          )}
          <Pager page={results} />
        </>
      ) : (
        <Empty>Digite uma palavra para começar.</Empty>
      )}
    </div>
  );
}

function Highlight({ text, term }: { text: string; term: string }) {
  const index = text
    .toLocaleLowerCase('pt-BR')
    .indexOf(term.toLocaleLowerCase('pt-BR'));
  return index < 0 ? (
    <>{text}</>
  ) : (
    <>
      {text.slice(0, index)}
      <mark>{text.slice(index, index + term.length)}</mark>
      {text.slice(index + term.length)}
    </>
  );
}
