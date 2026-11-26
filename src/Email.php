<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An ASCII mailbox accepted by PHP's email validator.
 * Local-part case is preserved; domains are case-insensitive.
 */
final readonly class Email implements Stringable, JsonSerializable
{
    public string $value;
    public string $local;
    public string $domain;

    public function __construct(string $email)
    {
        // Only ordinary surrounding spaces are accepted as presentation whitespace.
        if (preg_match('/[^\x20-\x7E]/', $email) === 1) {
            throw new InvalidArgumentException('Email must contain printable ASCII characters only.');
        }

        $email = trim($email, ' ');
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        // A quoted local-part may itself contain an @.
        $separator = strrpos($email, '@');
        $local = substr($email, 0, $separator);
        $domain = substr($email, $separator + 1);
        if (strlen($local) > 64 || strlen($domain) > 253) {
            throw new InvalidArgumentException('Email component exceeds its octet limit.');
        }

        $this->local = $local;
        $this->domain = strtolower($domain);
        $this->value = $this->local . '@' . $this->domain;
    }

    public static function fromString(string $email): self
    {
        return new self($email);
    }

    public static function tryFromString(string $email): ?self
    {
        try {
            return new self($email);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * By default compares local parts case-sensitively (RFC 5321).
     * Use strict: false only when the application deliberately ignores local-part case.
     */
    public function equals(self $other, bool $strict = true): bool
    {
        return $this->domain === $other->domain
            && ($strict ? $this->local === $other->local : strcasecmp($this->local, $other->local) === 0);
    }

    /** Returns the last DNS label, or null for an address literal. */
    public function tld(): ?string
    {
        if (str_starts_with($this->domain, '[')) {
            return null;
        }

        $position = strrpos($this->domain, '.');
        return $position === false ? null : substr($this->domain, $position + 1);
    }

    public function isFromDomain(string $domain): bool
    {
        return $this->domain === strtolower(trim($domain, ' '));
    }

    /** Obscures at least one character of the local part; not anonymization. */
    public function masked(): string
    {
        $length = strlen($this->local);
        $visible = min($length - 1, max(2, intdiv($length, 3)));

        return substr($this->local, 0, $visible)
            . str_repeat('*', $length - $visible)
            . '@' . $this->domain;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
