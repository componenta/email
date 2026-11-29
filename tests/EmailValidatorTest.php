<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Email;
use Componenta\Stdlib\EmailValidator;

it('validates raw address syntax without normalizing input', function (string $value, bool $expected): void {
    expect(EmailValidator::isValid($value))->toBe($expected);
})->with([
    'ordinary' => ['user@example.com', true],
    'plus addressing' => ['user+tag@example.com', true],
    'quoted local part' => ['"a@B"@example.com', true],
    'address literal' => ['a@[127.0.0.1]', true],
    'obsolete mixed quoting accepted by PHP' => ['a."b"@example.com', true],
    'empty' => ['', false],
    'malformed' => ['not-an-email', false],
    'surrounding spaces' => [' user@example.com ', false],
    'line break' => ["a\nb@example.com", false],
    'overlong local part' => [str_repeat('a', 65) . '@example.com', false],
]);

it('keeps raw validation distinct from value-object construction', function (): void {
    expect(EmailValidator::isValid(' user@example.com '))->toBeFalse()
        ->and(Email::tryFromString(' user@example.com ')?->value)->toBe('user@example.com')
        ->and(EmailValidator::isValid('a."b"@example.com'))->toBeTrue()
        ->and(Email::tryFromString('a."b"@example.com'))->toBeNull();
});
