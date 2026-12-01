<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

final class CheckResult
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    public const OK = 'ok';

    public string $id;

    public string $severity;

    public string $title;

    public string $explanation;

    /** @var list<string> */
    public array $steps;

    public ?string $adminUrl;

    public ?string $fixAction;

    /**
     * @param  list<string>  $steps
     */
    private function __construct(
        string $id,
        string $severity,
        string $title,
        string $explanation,
        array $steps,
        ?string $adminUrl,
        ?string $fixAction
    ) {
        $this->id = $id;
        $this->severity = $severity;
        $this->title = $title;
        $this->explanation = $explanation;
        $this->steps = $steps;
        $this->adminUrl = $adminUrl;
        $this->fixAction = $fixAction;
    }

    /**
     * @param  list<string>  $steps
     */
    public static function error(
        string $id,
        string $title,
        string $explanation,
        array $steps = [],
        ?string $adminUrl = null,
        ?string $fixAction = null
    ): self {
        return new self($id, self::ERROR, $title, $explanation, $steps, $adminUrl, $fixAction);
    }

    /**
     * @param  list<string>  $steps
     */
    public static function warning(
        string $id,
        string $title,
        string $explanation,
        array $steps = [],
        ?string $adminUrl = null,
        ?string $fixAction = null
    ): self {
        return new self($id, self::WARNING, $title, $explanation, $steps, $adminUrl, $fixAction);
    }

    public static function passed(string $id, string $title, string $explanation = ''): self
    {
        return new self($id, self::OK, $title, $explanation, [], null, null);
    }
}
