<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

final class ApiResult
{
    public const CONNECTED = 'connected';

    public const MISSING_KEY = 'missing_key';

    public const INVALID_KEY = 'invalid_key';

    public const NOT_ENABLED = 'not_enabled';

    public const UNREACHABLE = 'unreachable';

    public const UNEXPECTED_RESPONSE = 'unexpected_response';

    private string $state;

    /** @var array<mixed> */
    private array $data;

    private ?string $errorMessage;

    /**
     * @param  array<mixed>  $data
     */
    public function __construct(string $state, array $data = [], ?string $errorMessage = null)
    {
        $this->state = $state;
        $this->data = $data;
        $this->errorMessage = $errorMessage;
    }

    /**
     * A request that never got an answer from PlugnRank, with the transport error that stopped it.
     */
    public static function unreachable(string $errorMessage): self
    {
        return new self(self::UNREACHABLE, [], $errorMessage === '' ? null : $errorMessage);
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function state(): string
    {
        return $this->state;
    }

    /**
     * @return array<mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    public function isConnected(): bool
    {
        return $this->state === self::CONNECTED;
    }

    public function siteName(): string
    {
        return $this->stringValue($this->section('site'), 'name') ?? '';
    }

    /**
     * @return array{base_url: string, username: string|null, is_active: bool, last_validated_at: string|null, last_validation_error: string|null}|null
     */
    public function connection(): ?array
    {
        $connection = $this->data['connection'] ?? null;

        if (! is_array($connection)) {
            return null;
        }

        $username = $this->stringValue($connection, 'username');

        return [
            'base_url' => $this->stringValue($connection, 'base_url') ?? '',
            'username' => $username === '' ? null : $username,
            'is_active' => ($connection['is_active'] ?? false) === true,
            'last_validated_at' => $this->stringValue($connection, 'last_validated_at'),
            'last_validation_error' => $this->stringValue($connection, 'last_validation_error'),
        ];
    }

    public function seoMetadataEnabled(): bool
    {
        return ($this->section('seo')['metadata_override_enabled'] ?? false) === true;
    }

    public function seoTargetPlugin(): string
    {
        return $this->stringValue($this->section('seo'), 'target_plugin') ?? '';
    }

    /**
     * @return array{status: string, failure_code: string|null, message: string|null}|null
     */
    public function latestPublishAttempt(): ?array
    {
        $attempts = $this->data['recent_publish_attempts'] ?? null;

        if (! is_array($attempts) || ! isset($attempts[0]) || ! is_array($attempts[0])) {
            return null;
        }

        return [
            'status' => $this->stringValue($attempts[0], 'status') ?? '',
            'failure_code' => $this->stringValue($attempts[0], 'failure_code'),
            'message' => $this->stringValue($attempts[0], 'message'),
        ];
    }

    /**
     * @return array<mixed>
     */
    private function section(string $name): array
    {
        $section = $this->data[$name] ?? null;

        return is_array($section) ? $section : [];
    }

    /**
     * @param  array<mixed>  $values
     */
    private function stringValue(array $values, string $key): ?string
    {
        $value = $values[$key] ?? null;

        return is_string($value) ? $value : null;
    }
}
