# Componenta Email

Immutable email address value object with validation, normalization, masking, domain helpers, and JSON/string serialization.

Use it at application boundaries where a validated email address should be represented as a typed value instead of a raw string.

## Installation

```bash
composer require componenta/email
```

## Related Packages

This package validates email values without neighboring Componenta packages.

| Package | Why it may be used nearby |
|---|---|
| `componenta/validation` | Validates user input before creating `Email`. |
| `componenta/auth` | Can use email for login, password reset, or magic-link flows. |
| `componenta/cqrs` | Commands can type email fields with this value object. |

## Usage

```php
use Componenta\Stdlib\Email;

$email = Email::fromString('Ada@Example.COM');

(string) $email;        // "Ada@example.com"
$email->local;          // "Ada"
$email->domain;         // "example.com"
$email->isFromDomain('example.com'); // true
$email->masked();       // "Ad*@example.com"
```

## Validation

`EmailValidator::isValid(string $email): bool` checks the original string with PHP's `FILTER_VALIDATE_EMAIL` without allocating an `Email` or normalizing the input. It is a syntax check, not a guarantee that the stricter value object can be constructed. For example, surrounding spaces are not accepted by the raw validator, while obsolete mixed quoting accepted by PHP is not supported by the value object.

`new Email()` and `Email::fromString()` throw `InvalidArgumentException` when:

- the address is empty
- the address is not accepted by `FILTER_VALIDATE_EMAIL`
- the full address exceeds 254 characters
- the local part exceeds 64 characters
- the domain exceeds 253 characters

Use `Email::tryFromString()` when invalid input should produce `null`.

## Normalization

Before upgrading from 1.x, export stored PHP-serialized `Email` objects to strings using 1.x. Rebuild them with `Email::fromString()` after upgrading.

The constructor trims ordinary surrounding ASCII spaces, rejects control characters and non-ASCII input, preserves local-part case and lowercases the domain. Limits are in octets. Unicode domains must be converted to ASCII A-labels before construction; SMTPUTF8 is not supported. Validation uses PHP FILTER_VALIDATE_EMAIL and does not verify mailbox ownership or deliverability.

## Helpers

- `equals()` compares local parts case-sensitively by default; opt into `strict: false` only as application policy
- `tld()` returns the last DNS label or null for address literals
- `isFromDomain()` performs case-insensitive domain comparison
- `masked()` hides at least one local-part character; it does not anonymize the address

Equality compares decoded SMTP local parts (RFC 5321 §4.1.2): equivalent quoted forms compare equal, without changing the original accepted spelling used for string and JSON output. Masking hides semantic local-part characters, not merely quote syntax.

The supported ASCII SMTP local-part forms are a dot-string or a single quoted string accepted by PHP's validator. Obsolete mixed quoted/unquoted words are rejected rather than decoded ambiguously. This intentionally remains a subset of the full SMTP mailbox grammar.
