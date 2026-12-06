import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type {
  Post,
  Area,
  Community,
  Book,
  Content as Doc,
  Reference,
} from '../types';
import { typeLabels } from '../types';
import { Button } from '../components/ui/button';
import { Field, Errors } from '../components/common';
import Editor from '../components/Editor';
import { Content } from '../components/Content';
export default function PostEditor({
  post,
  areas,
  communities,
  books,
}: {
  post: Post | null;
  areas: Area[];
  communities: Community[];
  books: Book[];
}) {
  const [preview, setPreview] = useState(false);
  const form = useForm({
    title: post?.title ?? '',
    summary: post?.summary ?? '',
    type: post?.type ?? 'discussion',
    community_id: post?.community_id ?? '',
    academic_area_id: post?.academic_area_id ?? areas[0]?.id ?? '',
    book_id: post?.book_id ?? '',
    content:
      post?.content ??
      ({ type: 'doc', content: [{ type: 'paragraph' }] } as Doc),
    status: post?.status ?? 'draft',
    visibility: post?.visibility ?? 'public',
    tags: post?.tags.map((t) => t.name) ?? ([] as string[]),
    references: (post?.references ?? []).map((r) => ({
      ...r,
      publisher: r.publisher ?? '',
      doi: r.doi ?? '',
      isbn: r.isbn ?? '',
      url: r.url ?? '',
      accessed_at: r.accessed_at ?? '',
    })) as Reference[],
  });
  const upload = useForm({ file: null as File | null });
  return (
    <div className="narrow">
      <Head title={post ? 'Editar publicação' : 'Nova publicação'} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Uma contribuição de cada vez</span>
          <h1>{post ? 'Editar publicação' : 'Nova publicação'}</h1>
        </div>
        <Button variant="outline" onClick={() => setPreview(!preview)}>
          {preview ? 'Continuar editando' : 'Pré-visualizar'}
        </Button>
      </div>
      <Errors errors={form.errors} />
      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (post) form.put('/publicacoes/' + post.id);
          else form.post('/publicacoes');
        }}
      >
        <section className="panel">
          <div className="form-grid">
            <Field label="Tipo de publicação">
              <select
                value={form.data.type}
                onChange={(e) => form.setData('type', e.target.value)}
              >
                {Object.entries(typeLabels).map(([v, l]) => (
                  <option value={v} key={v}>
                    {l}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Área acadêmica">
              <select
                required
                value={form.data.academic_area_id}
                onChange={(e) =>
                  form.setData('academic_area_id', Number(e.target.value))
                }
              >
                <option value="">Selecione</option>
                {areas.map((a) => (
                  <option key={a.id} value={a.id}>
                    {a.name}
                  </option>
                ))}
              </select>
            </Field>
          </div>
          <Field label="Título">
            <input
              required
              minLength={5}
              maxLength={200}
              value={form.data.title}
              onChange={(e) => form.setData('title', e.target.value)}
            />
          </Field>
          <Field label="Resumo (opcional)">
            <textarea
              maxLength={500}
              value={form.data.summary}
              onChange={(e) => form.setData('summary', e.target.value)}
            />
          </Field>
          <div className="form-grid">
            <Field label="Comunidade (opcional)">
              <select
                value={form.data.community_id}
                onChange={(e) => form.setData('community_id', e.target.value)}
              >
                <option value="">Sem comunidade</option>
                {communities.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Livro relacionado (opcional)">
              <select
                value={form.data.book_id}
                onChange={(e) => form.setData('book_id', e.target.value)}
              >
                <option value="">Nenhum</option>
                {books.map((b) => (
                  <option value={b.id} key={b.id}>
                    {b.title}
                  </option>
                ))}
              </select>
            </Field>
          </div>
          <Field label="Tags, separadas por vírgula">
            <input
              value={form.data.tags.join(',')}
              onChange={(e) =>
                form.setData('tags', e.target.value.split(',').slice(0, 8))
              }
            />
          </Field>
          <h3 style={{ marginBottom: 15 }}>Conteúdo</h3>
          {preview ? (
            <Content document={form.data.content} />
          ) : (
            <Editor
              value={form.data.content}
              onChange={(value) => form.setData('content', value)}
            />
          )}
          <p className="muted" style={{ marginTop: 15 }}>
            Compartilhe apenas materiais próprios ou que você tenha autorização
            para distribuir.
          </p>
        </section>
        <section className="panel">
          <h2>Referências bibliográficas</h2>
          <p className="muted">
            Representação bibliográfica básica; não certificada como ABNT.
          </p>
          {form.data.references.map((ref, index) => (
            <div className="panel" key={index} style={{ marginTop: 20 }}>
              <div className="form-grid">
                <Field label="Tipo">
                  <select
                    value={ref.type}
                    onChange={(e) =>
                      form.setData(
                        'references',
                        form.data.references.map((r, i) =>
                          i === index ? { ...r, type: e.target.value } : r,
                        ),
                      )
                    }
                  >
                    {[
                      ['book', 'Livro'],
                      ['article', 'Artigo'],
                      ['website', 'Site'],
                      ['other', 'Outro'],
                    ].map(([v, l]) => (
                      <option value={v} key={v}>
                        {l}
                      </option>
                    ))}
                  </select>
                </Field>
                {(
                  [
                    'author',
                    'title',
                    'year',
                    'publisher',
                    'doi',
                    'isbn',
                    'url',
                    'accessed_at',
                  ] as const
                ).map((key) => (
                  <Field
                    key={key}
                    label={
                      {
                        author: 'Autor ou organização',
                        title: 'Título',
                        year: 'Ano',
                        publisher: 'Editora ou periódico',
                        doi: 'DOI',
                        isbn: 'ISBN',
                        url: 'URL https',
                        accessed_at: 'Data de acesso',
                      }[key]
                    }
                  >
                    <input
                      type={
                        key === 'year'
                          ? 'number'
                          : key === 'accessed_at'
                            ? 'date'
                            : 'text'
                      }
                      value={ref[key] ?? ''}
                      required={key === 'author' || key === 'title'}
                      onChange={(e) =>
                        form.setData(
                          'references',
                          form.data.references.map((r, i) =>
                            i === index
                              ? {
                                  ...r,
                                  [key]:
                                    key === 'year'
                                      ? e.target.value
                                        ? Number(e.target.value)
                                        : null
                                      : e.target.value,
                                }
                              : r,
                          ),
                        )
                      }
                    />
                  </Field>
                ))}
              </div>
              <Button
                type="button"
                variant="outline"
                onClick={() =>
                  form.setData(
                    'references',
                    form.data.references.filter((_, i) => i !== index),
                  )
                }
              >
                Remover referência
              </Button>
            </div>
          ))}
          <Button
            type="button"
            variant="outline"
            onClick={() =>
              form.setData('references', [
                ...form.data.references,
                {
                  type: 'book',
                  author: '',
                  title: '',
                  year: null,
                  publisher: '',
                  doi: '',
                  isbn: '',
                  url: '',
                  accessed_at: '',
                },
              ])
            }
          >
            Adicionar referência
          </Button>
        </section>
        <section className="panel">
          <div className="form-grid">
            <Field label="Estado">
              <select
                value={form.data.status}
                onChange={(e) => form.setData('status', e.target.value)}
              >
                <option value="draft">Rascunho</option>
                <option value="published">Publicado</option>
                <option value="archived">Arquivado</option>
              </select>
            </Field>
            <Field label="Visibilidade">
              <select
                value={form.data.visibility}
                onChange={(e) => form.setData('visibility', e.target.value)}
              >
                <option value="public">Pública</option>
                <option value="private">Somente eu</option>
              </select>
            </Field>
          </div>
          <Button disabled={form.processing}>
            {form.processing ? 'Salvando…' : 'Salvar publicação'}
          </Button>
        </section>
      </form>
      {post && (
        <section className="panel">
          <h2>Anexos</h2>
          <p className="muted">
            PDF, texto e imagens. Até 10 arquivos, com 10 MB cada.
          </p>
          {post.attachments?.map((a) => (
            <p key={a.id}>
              <a href={'/anexos/' + a.id}>
                {a.name} · /anexos/{a.id}
              </a>
            </p>
          ))}
          <form
            onSubmit={(e) => {
              e.preventDefault();
              upload.post('/publicacoes/' + post.id + '/anexos', {
                forceFormData: true,
              });
            }}
          >
            <Errors errors={upload.errors} />
            <Field label="Arquivo autorizado">
              <input
                type="file"
                required
                accept=".pdf,.txt,.jpg,.jpeg,.png,.webp"
                onChange={(e) =>
                  upload.setData('file', e.target.files?.[0] ?? null)
                }
              />
            </Field>
            <Button disabled={upload.processing}>Anexar arquivo</Button>
          </form>
        </section>
      )}
    </div>
  );
}
