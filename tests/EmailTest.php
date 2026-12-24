<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Email;

it('preserves local-part case and lowercases the domain', function (): void {
    $email = Email::fromString(' John.Doe@Example.COM ');

    expect((string) $email)->toBe('John.Doe@example.com')
        ->and($email->local)->toBe('John.Doe')
        ->and($email->domain)->toBe('example.com')
        ->and($email->jsonSerialize())->toBe('John.Doe@example.com');
});

it('rejects invalid email addresses and offers a nullable constructor', function (): void {
    expect(fn () => Email::fromString('not-an-email'))->toThrow(\InvalidArgumentException::class)
        ->and(Email::tryFromString('not-an-email'))->toBeNull();
});

it('exposes domain helpers and a masked representation', function (): void {
    $email = Email::fromString('reader@example.co.uk');

    expect($email->isFromDomain('EXAMPLE.CO.UK'))->toBeTrue()
        ->and($email->tld())->toBe('uk')
        ->and($email->masked())->toBe('re****@example.co.uk');
});

it('uses strict equality by default with explicit opt-in folding', function (): void {
    $upper = Email::fromString('User@example.com');
    $lower = Email::fromString('user@EXAMPLE.COM');

    expect($upper->equals($lower))->toBeFalse()
        ->and($upper->equals($lower, strict: false))->toBeTrue()
        ->and($upper->equals($lower, strict: true))->toBeFalse()
        ->and($upper->equals(Email::fromString('User@EXAMPLE.COM'), strict: true))->toBeTrue();
});

it('masks every valid local-part length without negative repeat counts', function (string $address, string $expected): void {
    expect(Email::fromString($address)->masked())->toBe($expected);
})->with([
    'one character' => ['a@b.co', '*@b.co'],
    'two characters' => ['ab@b.co', 'a*@b.co'],
    'three characters' => ['abc@b.co', 'ab*@b.co'],
    'longer local part' => ['reader@example.com', 're****@example.com'],
]);


it('preserves quoted local parts containing @', function (): void {
    $email = Email::fromString('"a@B"@EXAMPLE.COM');
    expect($email->local)->toBe('"a@B"')
        ->and($email->domain)->toBe('example.com')
        ->and((string) $email)->toBe('"a@B"@example.com')
        ->and($email->equals(Email::fromString($email->jsonSerialize())))->toBeTrue();
});

it('compares decoded local parts while preserving their spelling through JSON', function (): void {
    $quoted = Email::fromString('  "a\@b"@EXAMPLE.COM  ');
    $plain = Email::fromString('"a@b"@example.com');

    expect($quoted->equals($plain))->toBeTrue()
        ->and($quoted->masked())->toBe('a@*@example.com')
        ->and($quoted->isFromDomain(' EXAMPLE.com '))->toBeTrue()
        ->and(json_decode(json_encode($quoted, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR))
        ->toBe('"a\@b"@example.com');
});

it('rejects control characters rather than repairing addresses', function (string $input): void {
    expect(Email::tryFromString($input))->toBeNull();
})->with(["a\nb@example.com", "a@example.com\r\n", "\0a@example.com", "a\tb@example.com"]);

it('does not return a DNS top-level domain for an address literal', function (): void {
    expect(Email::fromString('a@[127.0.0.1]')->tld())->toBeNull();
});

it('compares equivalent quoted local-part spellings', function (): void {
    $plain = Email::fromString('ab@example.com');
    expect($plain->equals(Email::fromString('"ab"@example.com')))->toBeTrue()
        ->and($plain->equals(Email::fromString('"a\b"@example.com')))->toBeTrue()
        ->and($plain->equals(Email::fromString('"AB"@example.com')))->toBeFalse()
        ->and($plain->equals(Email::fromString('"AB"@example.com'), strict: false))->toBeTrue();
});

it('masks semantic local-part characters rather than SMTP quoting syntax', function (): void {
    expect(Email::fromString('"a"@example.com')->masked())->toBe('*@example.com')
        ->and(Email::fromString('"ab"@example.com')->masked())->toBe('a*@example.com')
        ->and(Email::fromString('""@example.com')->masked())->toBe('*@example.com');
});

it('rejects obsolete mixed quoted local parts instead of corrupting their meaning', function (string $email): void {
    expect(Email::tryFromString($email))->toBeNull();
})->with(['a."b"@example.com', '"a".b@example.com', '"a"."b"@example.com']);

it('preserves escaped quotes inside a single SMTP quoted local part', function (): void {
    $email = Email::fromString('"a\"b"@example.com');
    expect($email->equals(Email::fromString($email->value)))->toBeTrue()
        ->and($email->masked())->toBe('a"*@example.com');
});

it('enforces mailbox and local-part length boundaries', function (): void {
    $local = str_repeat('a', 64);
    $domain = str_repeat('b', 63) . '.' . str_repeat('c', 63) . '.' . str_repeat('d', 61);
    $max = $local . '@' . $domain;

    expect(strlen($max))->toBe(254)
        ->and(Email::fromString($max)->value)->toBe($max)
        ->and(Email::tryFromString($max . 'd'))->toBeNull()
        ->and(Email::tryFromString($local . 'a@example.com'))->toBeNull();
});
