import { Head, useForm, router } from '@inertiajs/react';
import { useState } from 'react';
import type { Pagination } from '../types';
import { AdminNav } from './Admin';
import { Field, Errors, Pager, Empty } from '../components/common';
import { Button } from '../components/ui/button';
type Row = {
  id: number;
  [key: string]: string | number | boolean | null | object;
};
const labels: Record<string, string> = {
  name: 'Nome',
  title: 'Título',
  bio: 'Biografia',
  institution: 'Instituição',
  course: 'Curso',
  education: 'Formação',
  description: 'Descrição',
  parent_id: 'Área superior',
  icon: 'Ícone',
  sort_order: 'Ordem',
  active: 'Ativo',
  academic_area_id: 'Área acadêmica',
  rules: 'Regras',
  role: 'Permissão',
  disabled: 'Conta desativada',
  suspended_until: 'Suspenso até (AAAA-MM-DD)',
  status: 'Estado',
  language: 'Idioma',
  book_id: 'Livro',
  isbn: 'ISBN',
  publisher: 'Editora',
  year: 'Ano',
  edition_number: 'Número da edição',
  pages: 'Páginas',
  slug: 'Endereço',
  version: 'Versão',
  body: 'Conteúdo',
  requires_review: 'Pendente de revisão jurídica',
};
export default function AdminResource({
  resource,
  title,
  rows,
  fields,
  readOnlyCreate = false,
  options = {},
}: {
  resource: string;
  title: string;
  rows: Pagination<Row>;
  fields: string[];
  readOnlyCreate?: boolean;
  options?: Record<string, Record<string, string>>;
}) {
  const [editing, setEditing] = useState<number | null>(null);
  const [open, setOpen] = useState(false);
  const form = useForm<Record<string, string | boolean | number | null>>({});
  function edit(row?: Row) {
    const data: Record<string, string | boolean | number | null> = {};
    fields.forEach((key) => {
      const value = row?.[key];
      data[key] =
        typeof value === 'object'
          ? ''
          : (value ??
            (['active'].includes(key)
              ? true
              : ['disabled', 'requires_review'].includes(key)
                ? false
                : ''));
    });
    form.setData(data);
    setEditing(row?.id ?? null);
    setOpen(true);
  }
  const columns = rows.data[0]
    ? Object.keys(rows.data[0])
        .filter(
          (k) =>
            !['password', 'remember_token', 'content', 'search_text'].includes(
              k,
            ),
        )
        .slice(0, 7)
    : ['id', 'name'];
  return (
    <>
      <Head title={title} />
      <div className="page-heading">
        <h1>{title}</h1>
        {fields.length > 0 && !readOnlyCreate && (
          <Button onClick={() => edit()}>Novo registro</Button>
        )}
      </div>
      <AdminNav />
      <div className="panel table-scroll">
        <table className="data-table">
          <thead>
            <tr>
              {columns.map((c) => (
                <th key={c}>{labels[c] ?? c}</th>
              ))}
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            {rows.data.map((row) => (
              <tr key={row.id}>
                {columns.map((c) => (
                  <td key={c}>
                    {typeof row[c] === 'object'
                      ? JSON.stringify(row[c])
                      : String(row[c] ?? '—')}
                  </td>
                ))}
                <td>
                  {fields.length > 0 && (
                    <button className="text-button" onClick={() => edit(row)}>
                      Editar
                    </button>
                  )}
                  {[
                    'categorias',
                    'comunidades',
                    'livros',
                    'edicoes',
                    'autores',
                    'tags',
                  ].includes(resource) && (
                    <button
                      className="text-button"
                      style={{ marginLeft: 12 }}
                      onClick={() => {
                        if (
                          window.confirm(
                            'Excluir este registro? A operação será recusada se houver vínculos.',
                          )
                        )
                          router.delete('/admin/' + resource + '/' + row.id);
                      }}
                    >
                      Excluir
                    </button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {!rows.data.length && <Empty />}
      </div>
      <Pager page={rows} />
      {open && (
        <div className="modal-backdrop">
          <section
            role="dialog"
            aria-modal="true"
            aria-label="Editar registro"
            className="modal"
          >
            <h2>{editing ? 'Editar registro' : 'Novo registro'}</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                form.post(
                  '/admin/' + resource + (editing ? '/' + editing : ''),
                  { onSuccess: () => setOpen(false) },
                );
              }}
            >
              <Errors errors={form.errors} />
              {fields.map((key) =>
                ['active', 'disabled', 'requires_review'].includes(key) ? (
                  <label className="check" key={key}>
                    <input
                      type="checkbox"
                      checked={Boolean(form.data[key])}
                      onChange={(e) => form.setData(key, e.target.checked)}
                    />
                    {labels[key]}
                  </label>
                ) : (
                  <Field label={labels[key] ?? key} key={key}>
                    {options[key] ? (
                      <select
                        value={String(form.data[key] ?? '')}
                        onChange={(e) => form.setData(key, e.target.value)}
                      >
                        <option value="">Selecione</option>
                        {Object.entries(options[key]).map(([value, label]) => (
                          <option value={value} key={value}>
                            {label}
                          </option>
                        ))}
                      </select>
                    ) : ['body', 'description', 'rules'].includes(key) ? (
                      <textarea
                        value={String(form.data[key] ?? '')}
                        onChange={(e) => form.setData(key, e.target.value)}
                      />
                    ) : (
                      <input
                        value={String(form.data[key] ?? '')}
                        onChange={(e) => form.setData(key, e.target.value)}
                      />
                    )}
                  </Field>
                ),
              )}

              <div className="actions">
                <Button disabled={form.processing}>Salvar</Button>
                <Button
                  type="button"
                  variant="outline"
                  onClick={() => setOpen(false)}
                >
                  Cancelar
                </Button>
              </div>
            </form>
          </section>
        </div>
      )}
    </>
  );
}
