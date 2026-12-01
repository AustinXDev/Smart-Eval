<?php

declare(strict_types=1);

namespace App\Services\Settings;

/** Invalid settings form: one message per field (setting key or form field name). */
final class SettingsValidationException extends \RuntimeException
{
    /** @param array<string, string> $errors field => message */
    public function __construct(private array $errors)
    {
        parent::__construct(reset($errors) ?: 'Please check the highlighted fields.');
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
