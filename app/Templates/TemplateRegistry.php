<?php

declare(strict_types=1);

namespace App\Templates;

use InvalidArgumentException;

/**
 * The catalog of templates the API can serve. Registered in AppServiceProvider.
 */
final class TemplateRegistry
{
    /**
     * @var array<string, Template>
     */
    private array $templates = [];

    /**
     * @param  iterable<Template>  $templates
     */
    public function __construct(iterable $templates)
    {
        foreach ($templates as $template) {
            $this->templates[$template->key()] = $template;
        }
    }

    /**
     * @return array<string, Template>
     */
    public function all(): array
    {
        return $this->templates;
    }

    public function has(string $key): bool
    {
        return isset($this->templates[$key]);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function get(string $key): Template
    {
        return $this->templates[$key] ?? throw new InvalidArgumentException("Unknown template [{$key}].");
    }
}
