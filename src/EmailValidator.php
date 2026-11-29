<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

/** Checks the syntax of an unmodified email address using PHP's email filter. */
final class EmailValidator
{
    private function __construct() {}

    /** Does not trim, normalize, check deliverability, or construct an Email. */
    public static function isValid(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
