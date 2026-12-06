import { useEffect, useState } from 'react';
import type { Area, Community, Pagination } from '../types';
import { Field } from './common';
import { Button } from './ui/button';

type SuggestedCommunity = Community & { suggestion_reason?: string };
type Discovery = {
  communities: Pagination<Community>;
  suggestions: SuggestedCommunity[];
};

export function CourseInput({
  value,
  onChange,
}: {
  value: string;
  onChange: (value: string) => void;
}) {
  const [options, setOptions] = useState<Community[]>([]);
  useEffect(() => {
    const controller = new AbortController();
    if (value.trim().length < 2) return;
    const timer = window.setTimeout(() => {
      fetch(
        '/descobrir-comunidades?' +
          new URLSearchParams({ q: value.slice(0, 100) }),
        {
          signal: controller.signal,
          headers: { Accept: 'application/json' },
        },
      )
        .then((response) => {
          if (!response.ok) throw new Error('Busca indisponível');
          return response.json() as Promise<Discovery>;
        })
        .then((data) => {
          if (!controller.signal.aborted) setOptions(data.communities.data);
        })
        .catch(() => {});
    }, 300);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [value]);
  return (
    <Field label="Curso">
      <input
        list="course-options"
        value={value}
        maxLength={200}
        onChange={(event) => {
          setOptions([]);
          onChange(event.target.value);
        }}
        placeholder="Digite o nome do seu curso"
      />
      <datalist id="course-options">
        {options.map((option) => (
          <option key={option.id} value={option.name} />
        ))}
      </datalist>
      <small className="muted">
        Busque no catálogo ou informe outro curso. Seu vínculo continua
        autodeclarado.
      </small>
    </Field>
  );
}

export default function CommunityPicker({
  areas,
  initialChoices,
  selectedIds,
  onToggle,
  interests,
  course,
}: {
  areas: Area[];
  initialChoices: Community[];
  selectedIds: number[];
  onToggle: (id: number) => void;
  interests: number[];
  course: string;
}) {
  const [query, setQuery] = useState('');
  const [area, setArea] = useState('');
  const [page, setPage] = useState(1);
  const [data, setData] = useState<Discovery | null>(null);
  const [choices, setChoices] = useState<Record<number, Community>>(() =>
    Object.fromEntries(initialChoices.map((choice) => [choice.id, choice])),
  );
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [retry, setRetry] = useState(0);
  const interestKey = interests.join(',');
  const selectedKey = selectedIds.join(',');
  useEffect(() => {
    const controller = new AbortController();
    const timer = window.setTimeout(async () => {
      setLoading(true);
      setError('');
      const params = new URLSearchParams({
        q: query,
        area,
        page: String(page),
        course,
        empty_interests: interestKey ? '0' : '1',
      });
      interestKey
        .split(',')
        .filter(Boolean)
        .forEach((id) => params.append('interests[]', id));
      selectedKey
        .split(',')
        .filter(Boolean)
        .forEach((id) => params.append('selected[]', id));
      try {
        const response = await fetch('/descobrir-comunidades?' + params, {
          signal: controller.signal,
          headers: { Accept: 'application/json' },
        });
        if (!response.ok)
          throw new Error(
            'Não foi possível buscar as comunidades. Tente novamente.',
          );
        const next = (await response.json()) as Discovery;
        if (controller.signal.aborted) return;
        setData(next);
        setChoices((previous) => ({
          ...previous,
          ...Object.fromEntries(
            [...next.communities.data, ...next.suggestions].map((choice) => [
              choice.id,
              choice,
            ]),
          ),
        }));
      } catch {
        if (!controller.signal.aborted)
          setError('Não foi possível buscar as comunidades. Tente novamente.');
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }, 250);
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [query, area, page, interestKey, selectedKey, course, retry]);
  function choice(community: SuggestedCommunity) {
    return (
      <div className="community-choice" key={community.id}>
        <label className="check">
          <input
            type="checkbox"
            checked={selectedIds.includes(community.id)}
            disabled={
              !selectedIds.includes(community.id) && selectedIds.length >= 30
            }
            onChange={() => onToggle(community.id)}
          />
          {community.name}
        </label>
        <small>
          {community.area?.name}
          {community.suggestion_reason
            ? ` · ${community.suggestion_reason}`
            : ''}
        </small>
      </div>
    );
  }
  return (
    <div className="community-picker">
      <h3>Comunidades escolhidas ({selectedIds.length}/30)</h3>
      <div className="selected-communities" aria-label="Comunidades escolhidas">
        {selectedIds.map((id) => (
          <button
            type="button"
            key={id}
            className="community-chip"
            onClick={() => onToggle(id)}
            aria-label={
              'Remover ' + (choices[id]?.name ?? 'comunidade selecionada')
            }
          >
            {choices[id]?.name ?? 'Comunidade selecionada'}{' '}
            <span aria-hidden="true">×</span>
          </button>
        ))}
        {!selectedIds.length && (
          <p className="muted">
            Escolha as comunidades em que deseja começar. Você pode mudar
            depois.
          </p>
        )}
      </div>
      {selectedIds.length >= 30 && (
        <p className="notice">
          Você escolheu 30 comunidades. Remova uma para selecionar outra.
        </p>
      )}
      {data && data.suggestions.length > 0 && (
        <section aria-label="Sugestões para você">
          <h3>Sugestões para você</h3>
          <p className="muted">
            Seu curso vem primeiro, seguido das áreas de interesse. Outras
            opções ajudam a explorar novos temas.
          </p>
          <div className="community-choices">
            {data.suggestions.map(choice)}
          </div>
        </section>
      )}
      <div className="filters">
        <Field label="Buscar comunidades por curso ou tema">
          <input
            value={query}
            maxLength={100}
            onChange={(event) => {
              setQuery(event.target.value);
              setPage(1);
            }}
            placeholder="Ex.: Biologia, Filosofia, Engenharia"
          />
        </Field>
        <Field label="Filtrar comunidades por área">
          <select
            value={area}
            onChange={(event) => {
              setArea(event.target.value);
              setPage(1);
            }}
          >
            <option value="">Todas as áreas</option>
            {areas.map((item) => (
              <option key={item.id} value={item.id}>
                {item.name}
              </option>
            ))}
          </select>
        </Field>
      </div>
      <div role="status" aria-live="polite">
        {loading
          ? 'Buscando comunidades…'
          : data
            ? `${data.communities.total} comunidades encontradas · Página ${data.communities.current_page} de ${data.communities.last_page}`
            : ''}
      </div>
      {error ? (
        <div role="alert">
          <p>{error}</p>
          <Button
            type="button"
            variant="outline"
            onClick={() => setRetry((value) => value + 1)}
          >
            Tentar novamente
          </Button>
        </div>
      ) : (
        <div
          className="community-choices"
          aria-label="Resultados da busca"
          aria-busy={loading}
        >
          {data?.communities.data.map(choice)}
        </div>
      )}
      {!loading && !error && data?.communities.total === 0 && (
        <p className="muted">
          Nenhuma comunidade encontrada. Experimente outro nome ou área.
        </p>
      )}
      {data && data.communities.last_page > 1 && (
        <nav
          className="picker-pagination"
          aria-label="Páginas da busca de comunidades"
        >
          <Button
            type="button"
            variant="outline"
            disabled={loading || page === 1}
            onClick={() => setPage((value) => value - 1)}
          >
            Anterior
          </Button>
          <span>
            Página {data.communities.current_page} de{' '}
            {data.communities.last_page}
          </span>
          <Button
            type="button"
            variant="outline"
            disabled={loading || page >= data.communities.last_page}
            onClick={() => setPage((value) => value + 1)}
          >
            Próxima
          </Button>
        </nav>
      )}
    </div>
  );
}
