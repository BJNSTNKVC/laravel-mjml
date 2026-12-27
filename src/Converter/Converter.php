<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter;

use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Node;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Converter\Values\Source;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Converter
{
    /**
     * What was found in the files that others include, by path.
     *
     * @var array<string, Conversion>
     */
    private array $included = [];

    /**
     * Paths of the files being read, from the outside in.
     *
     * @var list<string>
     */
    private array $open = [];

    /**
     * Create a new converter instance.
     *
     * @param  string  $folder  Full path of the folder for the emails.
     */
    private function __construct(
        private readonly Filesystem $files,
        private readonly string $folder,
    ) {
        //
    }

    /**
     * Convert emails and check the files they include.
     *
     * @param  list<Source>  $sources
     * @return list<Conversion>
     *
     * @throws FileNotFoundException
     */
    public static function convert(Filesystem $files, array $sources, string $folder): array
    {
        $converter = new self($files, Source::resolve($folder));
        $conversions = [];

        foreach ($sources as $source) {
            $conversions[$source->path] = $converter->read($source);
        }

        return array_values([...$conversions, ...$converter->included]);
    }

    /**
     * Read a file that is an email, or that another one includes.
     *
     * @param  string|null  $parent  Tag of the component that includes it.
     *
     * @throws FileNotFoundException
     */
    private function read(Source $source, ?IncludeType $type = null, ?string $parent = null): Conversion
    {
        $this->open[] = $source->path;

        try {
            $contents = $this->files->get($source->path);

            return $type?->isCode() === true
                ? $this->code($source, $contents)
                : $this->mjml($source, $contents, $type instanceof IncludeType, $parent);
        } catch (InvalidMjml $exception) {
            return new Conversion($source, failure: $exception);
        } finally {
            array_pop($this->open);
        }
    }

    /**
     * Convert a file with components, unless others include it.
     *
     * @throws FileNotFoundException
     */
    private function mjml(Source $source, string $contents, bool $isIncluded, ?string $parent): Conversion
    {
        $document = Parser::parse($contents);
        $linked = $document->withNodes($this->link($source, $document->nodes, $parent));
        $expressions = Expression::all($contents);

        if ($isIncluded || $document->isPartial()) {
            $checker = Checker::included($document, $parent);

            return new Conversion($source, problems: self::problems($document, $checker), expressions: $expressions);
        }

        $blade = Writer::write($linked);
        $checker = Checker::email($document);

        return new Conversion(
            source: $source,
            blade: $blade,
            problems: self::problems($document, $checker),
            expressions: self::unsupported($expressions),
            variables: self::variables($expressions, $blade),
            missing: $checker->missing(),
        );
    }

    /**
     * Mistakes in a file, in the order they are in it.
     *
     * @return array<int, Problem>
     */
    private static function problems(Document $document, Checker $checker): array
    {
        return Collection::make([...$document->problems, ...$checker->problems()])
            ->unique(fn (Problem $problem): string => $problem->toString())
            ->sortBy('location', SORT_NATURAL)
            ->values()
            ->all();
    }

    /**
     * Expressions that are more than a variable.
     *
     * @param  list<Expression>  $expressions
     * @return list<Expression>
     */
    private static function unsupported(array $expressions): array
    {
        $unsupported = Arr::where(
            $expressions,
            fn (Expression $expression): bool => ! $expression->variable instanceof Variable,
        );

        return array_values($unsupported);
    }

    /**
     * Names of the variables an email fills in.
     *
     * @param  list<Expression>  $expressions
     * @return list<string>
     */
    private static function variables(array $expressions, string $blade): array
    {
        $names = Collection::make($expressions)
            ->map(fn (Expression $expression): ?Variable => $expression->variable)
            ->whereNotNull()
            ->filter(fn (Variable $variable): bool => Str::contains($blade, $variable->toBlade()))
            ->map(fn (Variable $variable): string => $variable->name)
            ->unique();

        return array_values($names->all());
    }

    /**
     * Check a file with CSS or HTML.
     */
    private function code(Source $source, string $contents): Conversion
    {
        Parser::code($contents);

        return new Conversion($source, expressions: Expression::all($contents));
    }

    /**
     * Lead the includes among nodes to their files.
     *
     * @param  list<Node>  $nodes
     * @param  string|null  $parent  Tag of the component around them.
     * @return list<Node>
     *
     * @throws FileNotFoundException
     */
    private function link(Source $source, array $nodes, ?string $parent): array
    {
        $linked = Arr::map($nodes, fn (Node $node): Node => match (true) {
            ! $node instanceof Element => $node,
            $node->tag === 'mj-include' => $this->include($source, $node, $parent),
            default => $node->withChildren($this->link($source, $node->children, $node->isComponent() ? $node->tag : $parent)),
        });

        return array_values($linked);
    }

    /**
     * Lead an include to its file, from the folder for the emails.
     *
     * @throws FileNotFoundException
     */
    private function include(Source $source, Element $element, ?string $parent): Element
    {
        $inclusion = Inclusion::of($element->attributes, $element->line);
        $included = $source->included($inclusion) ?? throw InvalidMjml::missingInclude($inclusion);

        if (in_array($included->path, $this->open, true)) {
            throw InvalidMjml::circularInclude($inclusion);
        }

        $this->included[$included->path] ??= $this->read($included, $inclusion->type, $parent);

        if ($this->included[$included->path]->failure instanceof InvalidMjml) {
            throw InvalidMjml::failedInclude($inclusion);
        }

        return $element->withAttribute('path', $included->pathFrom($source->folderIn($this->folder)));
    }
}
