import { Head } from '@inertiajs/react';
import type { Book as BookType, Listing, Post, Pagination } from '../types';
import { ListingCard, PostCard, Empty, Pager } from '../components/common';
export default function Book({
  book,
  listings,
  posts,
}: {
  book: BookType;
  listings: Pagination<Listing>;
  posts: Pagination<Post>;
}) {
  return (
    <div className="public-container">
      <Head title={book.title} />
      <span className="eyebrow">Catálogo acadêmico</span>
      <h1>{book.title}</h1>
      <p style={{ margin: '20px 0' }}>
        {book.authors.map((a) => a.name).join(', ')}
      </p>
      <p>{book.description}</p>
      <section className="panel" style={{ marginTop: 25 }}>
        <h2>Edições</h2>
        {book.editions?.map((e) => (
          <p key={e.id}>
            {e.publisher} · {e.year} · {e.isbn ?? 'Sem ISBN'}{' '}
            {e.pages && '· ' + e.pages + ' páginas'}
          </p>
        ))}
      </section>
      <h2 style={{ margin: '30px 0 20px' }}>Exemplares no sebo</h2>
      <div className="listing-grid">
        {listings.data.map((l) => (
          <ListingCard key={l.id} listing={l} />
        ))}
      </div>
      {!listings.data.length && <Empty>Nenhum exemplar anunciado.</Empty>}
      <Pager page={listings} />
      <h2 style={{ margin: '35px 0 20px' }}>Discussões, estudos e resenhas</h2>
      {posts.data.map((p) => (
        <PostCard key={p.id} post={p} />
      ))}
      {!posts.data.length && <Empty />}
      <Pager page={posts} />
    </div>
  );
}
