<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Converter\Linker;
use Bjnstnkvc\Mjml\Converter\Nodes\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Rendered;
use Bjnstnkvc\Mjml\Converter\Parser;
use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Converter\Values\Parts;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

class Loader
{
    /**
     * Paths of the files being loaded, from the outside in.
     *
     * @var list<string>
     */
    private array $open = [];

    /**
     * Mistakes in the files loaded so far.
     *
     * @var list<Problem>
     */
    private array $problems = [];

    /**
     * Load a file and those it includes.
     */
    public function load(Inclusion $inclusion, string $folder): Parts
    {
        return Linker::wrap($inclusion, $this->file($inclusion, $folder));
    }

    /**
     * Mistakes in the files loaded so far.
     *
     * @return list<Problem>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Parts of a file, with their components rendered.
     */
    private function file(Inclusion $inclusion, string $folder): Parts
    {
        $file = $inclusion->in($folder);

        if (! is_file($file)) {
            throw InvalidMjml::missingInclude($inclusion);
        }

        $path = (string) realpath($file);

        if (in_array($path, $this->open, true)) {
            throw InvalidMjml::circularInclude($inclusion);
        }

        $this->open[] = $path;

        try {
            return $inclusion->type->isCode() ? $this->code($path) : $this->mjml($path);
        } catch (InvalidMjml $exception) {
            throw $exception->in($path);
        } finally {
            array_pop($this->open);
        }
    }

    /**
     * Parts of a file with components.
     */
    private function mjml(string $path): Parts
    {
        $document = Parser::parse(File::get($path));
        $problems = Arr::map($document->problems, fn (Problem $problem): Problem => $problem->in($path));

        $this->problems = [...$this->problems, ...array_values($problems)];

        $parts = Linker::partial($document, fn (Inclusion $inclusion): Parts => $this->file($inclusion, dirname($path)));
        $builder = new Builder($path);

        return new Parts(self::rendered($builder, $parts->body), self::rendered($builder, $parts->head));
    }

    /**
     * Parts of a file with CSS or HTML.
     */
    private function code(string $path): Parts
    {
        $contents = Parser::code(File::get($path));

        return new Parts([new Rendered($contents)]);
    }

    /**
     * Render nodes, so that they can go in another file.
     *
     * @param  list<Node>  $nodes
     * @return list<Node>
     */
    private static function rendered(Builder $builder, array $nodes): array
    {
        return $nodes === [] ? [] : [new Rendered($builder->build($nodes))];
    }
}
