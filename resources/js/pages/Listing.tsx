import { Head, Link, router, usePage } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import type { Listing as ListingType, Shared } from '../types';
import { money, conditionLabels, statusLabels } from '../types';
import { Button } from '../components/ui/button';
import { ReportButton } from '../components/common';
export default function Listing({
  listing,
  canEdit,
}: {
  listing: ListingType;
  canEdit: boolean;
}) {
  const { auth } = usePage<Shared>().props;
  return (
    <div className="public-container">
      <Head title={listing.book.title} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">
            Sebo acadêmico · {statusLabels[listing.status]}
          </span>
          <h1>{listing.book.title}</h1>
          <p>{listing.book.authors.map((a) => a.name).join(', ')}</p>
        </div>
      </div>
      <div className="split">
        <div>
          <div className="book-cover" style={{ height: 350 }}>
            {listing.images[0] ? (
              <img
                src={'/storage/' + listing.images[0].path}
                alt="Fotografia do exemplar"
              />
            ) : (
              <>
                <BookOpen size={65} />
                <span>{listing.book.title}</span>
              </>
            )}
          </div>
          {listing.images.slice(1).map((img) => (
            <img
              key={img.id}
              src={'/storage/' + img.path}
              alt="Detalhe do exemplar"
              style={{ maxWidth: '100%', marginTop: 15 }}
            />
          ))}
        </div>
        <section className="panel">
          <span className="badge">{conditionLabels[listing.condition]}</span>
          <h2 style={{ fontSize: 42, margin: '20px 0' }}>
            {money(listing.price_cents)}
          </h2>
          <p style={{ whiteSpace: 'pre-wrap' }}>{listing.description}</p>
          <p className="muted" style={{ marginTop: 20 }}>
            {listing.city}, {listing.state}
          </p>
          <p className="muted">
            {listing.pickup && 'Retirada presencial'}{' '}
            {listing.shipping && '· Envio a combinar'}
          </p>
          <p style={{ margin: '20px 0' }}>
            Vendido por{' '}
            <Link
              className="text-button"
              href={'/perfil/' + listing.seller.username}
            >
              {listing.seller.name}
            </Link>
          </p>
          <Link className="text-button" href={'/livros/' + listing.book.slug}>
            Ver informações e estudos sobre este livro →
          </Link>
          {listing.edition && (
            <p className="muted">
              {listing.edition.publisher} · {listing.edition.year} ·{' '}
              {listing.edition.isbn ?? 'Sem ISBN'}
            </p>
          )}
          <div className="actions">
            {auth.user &&
              auth.user.id !== listing.user_id &&
              ['active', 'reserved'].includes(listing.status) && (
                <Button
                  onClick={() =>
                    router.post('/conversas', {
                      user_id: listing.user_id,
                      book_listing_id: listing.id,
                    })
                  }
                >
                  Conversar com vendedor
                </Button>
              )}
            {!auth.user && (
              <Button asChild>
                <Link href="/entrar">Entre para conversar</Link>
              </Button>
            )}
            {canEdit && (
              <>
                <Button asChild variant="outline">
                  <Link href={'/anuncios/' + listing.id + '/editar'}>
                    Editar anúncio
                  </Link>
                </Button>
                {['active', 'reserved', 'sold', 'inactive']
                  .filter((s) => s !== listing.status)
                  .map((s) => (
                    <Button
                      key={s}
                      variant="outline"
                      onClick={() => {
                        if (
                          window.confirm(
                            'Alterar anúncio para ' + statusLabels[s] + '?',
                          )
                        )
                          router.post('/anuncios/' + listing.id + '/status', {
                            status: s,
                          });
                      }}
                    >
                      {s === 'sold' ? 'Marcar como vendido' : statusLabels[s]}
                    </Button>
                  ))}
              </>
            )}
            {auth.user && <ReportButton type="listing" id={listing.id} />}
          </div>
        </section>
      </div>
      <p className="notice" style={{ marginTop: 25 }}>
        Negociação direta entre usuários. O Phronesis não processa pagamentos
        nem oferece garantia financeira. Confira o exemplar, verifique o
        vendedor e prefira locais públicos para encontros. Não compartilhe
        documentos ou senhas.
      </p>
    </div>
  );
}
