<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * @see Tests\ApiClientTest
 */
final class ApiClient
{
    public const KEY_OPTION = 'plugnrank_site_key';

    public const STATUS_CACHE_KEY = 'plugnrank_status';

    private const DEFAULT_API_URL = 'https://app.plugnrank.com';

    private const STATUS_PATH = '/api/plugin/v1/status';

    private const CACHE_SECONDS = 5 * MINUTE_IN_SECONDS;

    /** Answers PlugnRank gave about the site; a missing or unreadable answer is requested again next time. */
    private const DEFINITIVE_STATES = [
        ApiResult::CONNECTED,
        ApiResult::INVALID_KEY,
        ApiResult::NOT_ENABLED,
    ];

    public static function siteKey(): string
    {
        return Options::string(self::KEY_OPTION);
    }

    public static function apiUrl(): string
    {
        $apiUrl = defined('PLUGNRANK_API_URL') && is_string(PLUGNRANK_API_URL)
            ? PLUGNRANK_API_URL
            : self::DEFAULT_API_URL;

        return untrailingslashit($apiUrl);
    }

    public function fetchStatus(bool $refresh = false): ApiResult
    {
        $siteKey = self::siteKey();

        if ($siteKey === '') {
            return new ApiResult(ApiResult::MISSING_KEY);
        }

        $cached = get_transient(self::STATUS_CACHE_KEY);

        if (! $refresh && is_array($cached) && is_string($cached['state'] ?? null) && is_array($cached['data'] ?? null)) {
            return new ApiResult($cached['state'], $cached['data']);
        }

        $result = $this->requestStatus($siteKey);

        if (in_array($result->state(), self::DEFINITIVE_STATES, true)) {
            set_transient(self::STATUS_CACHE_KEY, [
                'state' => $result->state(),
                'data' => $result->data(),
            ], self::CACHE_SECONDS);
        } else {
            delete_transient(self::STATUS_CACHE_KEY);
        }

        return $result;
    }

    private function requestStatus(string $siteKey): ApiResult
    {
        $apiUrl = self::apiUrl();
        $statusPath = self::STATUS_PATH;
        $response = wp_remote_get("{$apiUrl}{$statusPath}", [
            'timeout' => 10,
            'user-agent' => 'PlugnRank/' . VERSION,
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => "Bearer {$siteKey}",
            ],
            'redirection' => 0,
            'limit_response_size' => 65536,
        ]);

        if (is_wp_error($response)) {
            return ApiResult::unreachable($response->get_error_message());
        }

        $statusCode = (int) wp_remote_retrieve_response_code($response);

        if ($statusCode === 401) {
            return new ApiResult(ApiResult::INVALID_KEY);
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($statusCode === 403 && is_array($body) && ($body['code'] ?? null) === 'plugin_not_enabled') {
            return new ApiResult(ApiResult::NOT_ENABLED);
        }

        if ($statusCode !== 200 || ! is_array($body) || ! is_array($body['data'] ?? null)) {
            return new ApiResult(ApiResult::UNEXPECTED_RESPONSE);
        }

        return new ApiResult(ApiResult::CONNECTED, $body['data']);
    }
}
