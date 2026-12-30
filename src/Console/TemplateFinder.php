<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console;

use Bjnstnkvc\Mjml\Console\Values\Template;
use Bjnstnkvc\Mjml\Exceptions\TemplateNotFound;

class TemplateFinder
{
    /**
     * Create a new finder instance.
     *
     * @param  string  $path  Folder holding a folder for each template.
     */
    public function __construct(
        private readonly string $path = __DIR__.'/../Templates',
    ) {
        //
    }

    /**
     * Templates by name.
     *
     * @return array<string, Template>
     */
    public function all(): array
    {
        $templates = [];

        foreach (glob($this->path.'/*/resources/views/*.blade.php') ?: [] as $view) {
            $template = new Template($view);

            $templates[$template->name()] = $template;
        }

        return $templates;
    }

    /**
     * Find a template by its name.
     *
     * @throws TemplateNotFound
     */
    public function find(string $name): Template
    {
        return $this->all()[$name] ?? throw new TemplateNotFound($name);
    }
}
