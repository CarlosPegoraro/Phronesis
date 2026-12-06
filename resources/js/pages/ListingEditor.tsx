import { Head, useForm } from '@inertiajs/react';
import type { Listing, Book, Area } from '../types';
import { conditionLabels, statusLabels } from '../types';
import { Field, Errors } from '../components/common';
import { Button } from '../components/ui/button';
export default function ListingEditor({
  listing,
  books,
  areas,
}: {
  listing: Listing | null;
  books: Book[];
  areas: Area[];
}) {
  const form = useForm({
    book_id: listing?.book_id ?? '',
    book_edition_id: listing?.book_edition_id ?? '',
    title: '',
    authors: '',
    isbn: '',
    publisher: '',
    year: '',
    academic_area_id: '',
    description: listing?.description ?? '',
    price_cents: listing?.price_cents ?? 0,
    condition: listing?.condition ?? 'good',
    city: listing?.city ?? '',
    state: listing?.state ?? 'SP',
    pickup: listing?.pickup ?? true,
    shipping: listing?.shipping ?? false,
    status: listing?.status ?? 'draft',
    images: [] as File[],
  });
  const selectedBook = books.find(
    (b) => String(b.id) === String(form.data.book_id),
  );
  return (
    <div className="narrow">
      <Head title="Anunciar livro" />
      <div className="page-heading">
        <h1>
          {listing ? 'Editar anúncio' : 'Um novo capítulo para seu livro'}
        </h1>
      </div>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          form.post(listing ? '/anuncios/' + listing.id : '/anuncios', {
            forceFormData: true,
          });
        }}
      >
        <Errors errors={form.errors} />
        <section className="panel">
          <h2>Livro e edição</h2>
          <Field label="Livro do catálogo">
            <select
              value={form.data.book_id}
              onChange={(e) => {
                form.setData('book_id', e.target.value);
                form.setData('book_edition_id', '');
              }}
            >
              <option value="">Cadastrar um novo livro</option>
              {books.map((b) => (
                <option value={b.id} key={b.id}>
                  {b.title}
                </option>
              ))}
            </select>
          </Field>
          {!form.data.book_id ? (
            <>
              <Field label="Título do livro">
                <input
                  required
                  value={form.data.title}
                  onChange={(e) => form.setData('title', e.target.value)}
                />
              </Field>
              <Field label="Autores, separados por ponto e vírgula">
                <input
                  required
                  value={form.data.authors}
                  onChange={(e) => form.setData('authors', e.target.value)}
                />
              </Field>
              <div className="form-grid">
                {(['isbn', 'publisher', 'year'] as const).map((key) => (
                  <Field
                    label={
                      {
                        isbn: 'ISBN (opcional)',
                        publisher: 'Editora',
                        year: 'Ano de publicação',
                      }[key]
                    }
                    key={key}
                  >
                    <input
                      value={form.data[key]}
                      onChange={(e) => form.setData(key, e.target.value)}
                    />
                  </Field>
                ))}
                <Field label="Área acadêmica">
                  <select
                    value={form.data.academic_area_id}
                    onChange={(e) =>
                      form.setData('academic_area_id', e.target.value)
                    }
                  >
                    <option value="">Selecione (opcional)</option>
                    {areas.map((a) => (
                      <option key={a.id} value={a.id}>
                        {a.name}
                      </option>
                    ))}
                  </select>
                </Field>
              </div>
            </>
          ) : (
            <Field label="Edição">
              <select
                value={form.data.book_edition_id}
                onChange={(e) =>
                  form.setData('book_edition_id', e.target.value)
                }
              >
                <option value="">Edição não informada</option>
                {selectedBook?.editions?.map((ed) => (
                  <option key={ed.id} value={ed.id}>
                    {ed.publisher} · {ed.year} · {ed.isbn ?? 'Sem ISBN'}
                  </option>
                ))}
              </select>
            </Field>
          )}
        </section>
        <section className="panel">
          <h2>Seu exemplar</h2>
          <Field label="Descrição do estado do exemplar">
            <textarea
              required
              minLength={10}
              value={form.data.description}
              onChange={(e) => form.setData('description', e.target.value)}
            />
          </Field>
          <div className="form-grid">
            <Field label="Preço em reais">
              <input
                type="number"
                required
                min="0.01"
                step="0.01"
                value={form.data.price_cents ? form.data.price_cents / 100 : ''}
                onChange={(e) =>
                  form.setData(
                    'price_cents',
                    Math.round(Number(e.target.value) * 100),
                  )
                }
              />
            </Field>
            <Field label="Conservação">
              <select
                value={form.data.condition}
                onChange={(e) => form.setData('condition', e.target.value)}
              >
                {Object.entries(conditionLabels).map(([v, l]) => (
                  <option key={v} value={v}>
                    {l}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Cidade">
              <input
                required
                value={form.data.city}
                onChange={(e) => form.setData('city', e.target.value)}
              />
            </Field>
            <Field label="Estado">
              <select
                value={form.data.state}
                onChange={(e) => form.setData('state', e.target.value)}
              >
                {'AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'
                  .split(' ')
                  .map((v) => (
                    <option key={v}>{v}</option>
                  ))}
              </select>
            </Field>
          </div>
          <label className="check">
            <input
              type="checkbox"
              checked={form.data.pickup}
              onChange={(e) => form.setData('pickup', e.target.checked)}
            />
            Retirada presencial
          </label>
          <label className="check">
            <input
              type="checkbox"
              checked={form.data.shipping}
              onChange={(e) => form.setData('shipping', e.target.checked)}
            />
            Envio a combinar
          </label>
          <Field label="Fotos do exemplar (até 6, JPG, PNG ou WebP)">
            <input
              type="file"
              multiple
              accept=".jpg,.jpeg,.png,.webp"
              onChange={(e) =>
                form.setData('images', Array.from(e.target.files ?? []))
              }
            />
          </Field>
          <Field label="Disponibilidade">
            <select
              value={form.data.status}
              onChange={(e) => form.setData('status', e.target.value)}
            >
              {['draft', 'active', 'reserved', 'sold', 'inactive'].map((v) => (
                <option key={v} value={v}>
                  {statusLabels[v]}
                </option>
              ))}
            </select>
          </Field>
          <p className="notice">
            A negociação é direta. O Phronesis não recebe pagamentos e não
            oferece garantia financeira.
          </p>
          <Button disabled={form.processing}>
            {form.processing ? 'Salvando…' : 'Salvar anúncio'}
          </Button>
        </section>
      </form>
    </div>
  );
}
