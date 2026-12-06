<?php

use App\Domains\Marketplace\Isbn;
use App\Domains\Publishing\ContentSanitizer;
use Illuminate\Validation\ValidationException;

test('structured content discards HTML events and unsafe links', function () {
    $clean = (new ContentSanitizer)->sanitize(['type' => 'doc', 'attrs' => ['onclick' => 'alert(1)'], 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]]]]);
    expect($clean)->not->toHaveKey('attrs');
    expect($clean['content'][0])->not->toHaveKey('marks');
});
test('active content nodes are rejected', function () {
    (new ContentSanitizer)->sanitize(['type' => 'doc', 'content' => [['type' => 'iframe']]]);
})->throws(ValidationException::class);
test('excessively nested content is rejected', function () {
    $node = ['type' => 'paragraph'];
    for ($i = 0; $i < 25; $i++) {
        $node = ['type' => 'blockquote', 'content' => [$node]];
    }
    (new ContentSanitizer)->sanitize(['type' => 'doc', 'content' => [$node]]);
})->throws(ValidationException::class);
test('ISBN validates checksums and canonicalizes ISBN10', function () {
    expect(Isbn::valid('978-0-306-40615-7'))->toBeTrue();
    expect(Isbn::valid('0-306-40615-2'))->toBeTrue();
    expect(Isbn::canonical('0-306-40615-2'))->toBe('9780306406157');
    expect(Isbn::valid('9780306406158'))->toBeFalse();
});
