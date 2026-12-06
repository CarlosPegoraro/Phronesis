<?php

namespace App\Domains\Publishing;

use Illuminate\Validation\ValidationException;

class ContentSanitizer
{
    private int $nodes = 0;

    private const TYPES = ['doc', 'paragraph', 'text', 'heading', 'bulletList', 'orderedList', 'listItem', 'blockquote', 'codeBlock', 'hardBreak', 'horizontalRule', 'table', 'tableRow', 'tableHeader', 'tableCell', 'image', 'inlineMath', 'blockMath'];

    public function sanitize(array $document): array
    {
        $this->nodes = 0;
        if (strlen(json_encode($document, JSON_THROW_ON_ERROR)) > 500000) {
            throw ValidationException::withMessages(['content' => 'Limite de 500 KB por documento.']);
        }
        if (($document['type'] ?? null) !== 'doc') {
            throw ValidationException::withMessages(['content' => 'Documento inválido.']);
        }

        return $this->node($document, 0);
    }

    private function node(array $node, int $depth): array
    {
        if ($depth > 20 || ++$this->nodes > 5000 || ! in_array($node['type'] ?? '', self::TYPES, true)) {
            throw ValidationException::withMessages(['content' => 'Conteúdo não autorizado ou excessivamente complexo.']);
        }
        $clean = ['type' => $node['type']];
        if ($node['type'] === 'text') {
            $clean['text'] = mb_substr((string) ($node['text'] ?? ''), 0, 50000);
        }
        $attrs = $node['attrs'] ?? [];
        if (! is_array($attrs) || (isset($node['marks']) && ! is_array($node['marks'])) || (isset($node['text']) && ! is_string($node['text']))) {
            throw ValidationException::withMessages(['content' => 'Estrutura de conteúdo inválida.']);
        }
        foreach (['latex', 'src', 'alt'] as $attribute) {
            if (isset($attrs[$attribute]) && ! is_string($attrs[$attribute])) {
                throw ValidationException::withMessages(['content' => 'Atributo de conteúdo inválido.']);
            }
        }
        if ($node['type'] === 'heading') {
            $clean['attrs'] = ['level' => max(2, min(4, (int) ($attrs['level'] ?? 2)))];
        }
        if (in_array($node['type'], ['inlineMath', 'blockMath'])) {
            $clean['attrs'] = ['latex' => mb_substr((string) ($attrs['latex'] ?? ''), 0, 2000)];
        }
        if ($node['type'] === 'codeBlock') {
            $clean['attrs'] = ['language' => null];
        }
        if ($node['type'] === 'image') {
            $src = (string) ($attrs['src'] ?? '');
            if (! str_starts_with($src, '/anexos/')) {
                throw ValidationException::withMessages(['content' => 'Use uma imagem anexada a esta publicação.']);
            }
            $clean['attrs'] = ['src' => $src, 'alt' => mb_substr((string) ($attrs['alt'] ?? ''), 0, 200)];
        }
        foreach (($node['marks'] ?? []) as $mark) {
            if (! is_array($mark) || (isset($mark['attrs']) && ! is_array($mark['attrs']))) {
                throw ValidationException::withMessages(['content' => 'Formatação inválida.']);
            }
            if (in_array($mark['type'] ?? '', ['bold', 'italic', 'strike', 'code'])) {
                $clean['marks'][] = ['type' => $mark['type']];
            }
            if (($mark['type'] ?? '') === 'link') {
                $href = (string) ($mark['attrs']['href'] ?? '');
                if (filter_var($href, FILTER_VALIDATE_URL) && parse_url($href, PHP_URL_SCHEME) === 'https') {
                    $clean['marks'][] = ['type' => 'link', 'attrs' => ['href' => $href, 'target' => '_blank', 'rel' => 'noopener noreferrer nofollow']];
                }
            }
        }
        if (isset($node['content'])) {
            if (! is_array($node['content'])) {
                throw ValidationException::withMessages(['content' => 'Conteúdo inválido.']);
            }
            $clean['content'] = array_map(function ($child) use ($depth) {
                if (! is_array($child)) {
                    throw ValidationException::withMessages(['content' => 'Nó de conteúdo inválido.']);
                }

                return $this->node($child, $depth + 1);
            }, $node['content']);
        }

        return $clean;
    }

    public function plainText(array $node): string
    {
        return ($node['text'] ?? '').' '.implode(' ', array_map(fn ($child) => $this->plainText($child), $node['content'] ?? []));
    }
}
