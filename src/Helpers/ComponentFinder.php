<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Str;

class ComponentFinder
{
    /**
     * Create a new finder instance.
     *
     * @param  string  $path  Folder holding a folder for each component.
     * @param  string  $namespace  Namespace of that folder.
     */
    public function __construct(
        private readonly string $path = __DIR__.'/../Components',
        private readonly string $namespace = 'Bjnstnkvc\\Mjml\\Components',
    ) {
        //
    }

    /**
     * Component classes by the tag they render.
     *
     * @return array<string, string>
     */
    public function classes(): array
    {
        $classes = [];

        foreach (glob($this->path.'/*/View/Components/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            $folder = basename(dirname($file, 3));

            $classes[$this->tag($name)] = sprintf('%s\\%s\\View\\Components\\%s', $this->namespace, $folder, $name);
        }

        return $classes;
    }

    /**
     * Folders holding the component views.
     *
     * @return list<string>
     */
    public function views(): array
    {
        return glob($this->path.'/*/resources/views', GLOB_ONLYDIR) ?: [];
    }

    /**
     * MJML's tag for a component class.
     */
    private function tag(string $name): string
    {
        return $name === 'Mjml' ? 'mjml' : 'mj-'.Str::kebab($name);
    }
}
