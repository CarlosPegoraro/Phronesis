<?php

namespace App\Domains\Publishing;

use App\Models\Community;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SavePost
{
    public function execute(array $data, int $userId, ?Post $post = null): Post
    {
        return DB::transaction(function () use ($data, $userId, $post) {
            if (! empty($data['community_id']) && ! Community::whereKey($data['community_id'])->where('active', true)->whereNull('canonical_community_id')->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['community_id' => 'Esta comunidade está indisponível. Escolha outra comunidade.']);
            }
            $sanitizer = new ContentSanitizer;
            $content = $sanitizer->sanitize($data['content']);
            $references = $data['references'] ?? [];
            $tags = $data['tags'] ?? [];
            unset($data['references'],$data['tags']);
            $data['content'] = $content;
            $data['search_text'] = $sanitizer->plainText($content);
            $data['published_at'] = $data['status'] === 'published' ? ($post && $post->published_at ? $post->published_at : now()) : ($post ? $post->published_at : null);
            if (! $post) {
                $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(8));
                $data['user_id'] = $userId;
                $post = Post::create($data);
            } else {
                $post->update($data);
            }
            $post->references()->delete();
            $post->references()->createMany($references);
            $ids = [];
            foreach (array_unique($tags) as $name) {
                $slug = Str::slug($name);
                if ($slug !== '') {
                    $ids[] = Tag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
                }
            }
            $post->tags()->sync($ids);

            return $post;
        });
    }
}
