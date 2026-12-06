import { Head, Link } from '@inertiajs/react';
import type { Pagination, Post } from '../types';
import { PostCard, Pager, Empty } from '../components/common';
import { Button } from '../components/ui/button';
export default function PostList({
  title,
  posts,
}: {
  title: string;
  posts: Pagination<Post>;
}) {
  return (
    <div className="public-container">
      <Head title={title} />
      <div className="page-heading">
        <div>
          <span className="eyebrow">Conhecimento em construção</span>
          <h1>{title}</h1>
        </div>
        <Button asChild>
          <Link href="/publicacoes/criar">Nova publicação</Link>
        </Button>
      </div>
      {posts.data.map((p) => (
        <PostCard key={p.id} post={p} />
      ))}
      {!posts.data.length && <Empty />}
      <Pager page={posts} />
    </div>
  );
}
