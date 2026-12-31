<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Enums\IncludeType;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Translation\Translator;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Converter\Values\Source;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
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
     * @param  Syntax|null  $syntax  Template language the files are written in.
     */
    private function __construct(
        private readonly Filesystem $files,
        private readonly string $folder,
        private readonly ?Syntax $syntax = null,
    ) {
        //
    }

    /**
     * Convert emails and check the files they include.
     *
     * @param  list<Source>  $sources
     * @param  Syntax|null  $syntax  Template language the files are written in.
     * @return list<Conversion>
     *
     * @throws FileNotFoundException
     */
    public static function convert(Filesystem $files, array $sources, string $folder, ?Syntax $syntax = null): array
    {
        $converter = new self($files, Source::resolve($folder), $syntax);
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

            return $type instanceof IncludeType && $type->isCode()
                ? $this->code($source, $contents, $type)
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
        if ($this->syntax instanceof Syntax) {
            return $this->script($source, $contents, $this->syntax, $isIncluded, $parent);
        }

        $document = Parser::parse($contents);
        $linked = $document->withNodes($this->link($source, $document->nodes, $parent));
        $expressions = Expression::all($contents);

        if ($isIncluded || $document->isPartial()) {
            $checker = Checker::included($document, $parent);

            return new Conversion(
                source: $source,
                problems: self::problems($document, $checker),
                expressions: self::unsupported($expressions),
                variables: self::variables(self::shared($linked)),
            );
        }

        $email = $linked->withoutBlade();
        $blade = Writer::write($email);
        $checker = Checker::email($document);

        return new Conversion(
            source: $source,
            blade: $blade,
            problems: self::problems($document, $checker),
            expressions: self::unsupported($expressions),
            variables: self::printed(self::variables([$email->email()]), $blade),
            missing: $checker->missing(),
        );
    }

    /**
     * Convert a file written in a template language.
     *
     * @throws FileNotFoundException
     */
    private function script(Source $source, string $contents, Syntax $syntax, bool $isIncluded, ?string $parent): Conversion
    {
        $script = Script::read($contents, $syntax);
        $document = Parser::parse($script->contents);
        $linked = $document->withNodes($this->link($source, self::withPaths($document->nodes, $script), $parent));

        if ($isIncluded || $document->isPartial()) {
            // Emails load this file just as it is, and nothing in there knows the language
            // it is written in. We will check what the package is going to read, and
            // only fill in the variables that mean the same without the language.
            $written = Parser::parse($contents);
            $translation = Translator::translate($linked, $script, $syntax);

            return new Conversion(
                source: $source,
                problems: self::problems($written, Checker::included($written, $parent)),
                expressions: $translation->unfilled(),
                variables: $translation->shared(),
            );
        }

        $translation = Translator::translate($linked->withoutBlade(), $script, $syntax);
        $checker = Checker::email($document);

        return new Conversion(
            source: $source,
            blade: Writer::translation($translation),
            problems: self::problems($document, $checker, $script),
            expressions: $translation->unsupported(),
            variables: $translation->variables,
            missing: array_values(Arr::map($checker->missing(), fn (string $tag): string => $script->restore($tag))),
        );
    }

    /**
     * Put back the expressions in the attributes of includes.
     *
     * @param  list<Node>  $nodes
     * @return list<Node>
     */
    private static function withPaths(array $nodes, Script $script): array
    {
        return array_values(Arr::map($nodes, fn (Node $node): Node => match (true) {
            ! $node instanceof Element => $node,
            $node->tag === 'mj-include' => $node->withAttributes(Arr::map(
                $node->attributes,
                fn (string $value): string => $script->restore($value),
            )),
            default => $node->withChildren(self::withPaths($node->children, $script)),
        }));
    }

    /**
     * Mistakes in a file, in the order they are in it.
     *
     * @param  Script|null  $script  Expressions to put back in what they say.
     * @return array<int, Problem>
     */
    private static function problems(Document $document, Checker $checker, ?Script $script = null): array
    {
        return Collection::make([...$document->problems, ...$checker->problems()])
            ->map(fn (Problem $problem): Problem => $script instanceof Script
                ? new Problem($script->restore($problem->message), $script->restore($problem->tag), $problem->location)
                : $problem)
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
     * Nodes that an included file adds to an email.
     *
     * @return list<Node>
     */
    private static function shared(Document $document): array
    {
        if ($document->isPartial()) {
            return $document->nodes;
        }

        $nodes = Collection::make($document->email()->children)
            ->whereInstanceOf(Element::class)
            ->flatMap(fn (Element $element): array => $element->tag === 'mj-include' ? [$element] : $element->children);

        return array_values($nodes->all());
    }

    /**
     * Names of the variables in nodes and the files they include.
     *
     * @param  list<Node>  $nodes
     * @return list<string>
     */
    private static function variables(array $nodes): array
    {
        $names = Collection::make($nodes)
            ->flatMap(fn (Node $node): array => match (true) {
                $node instanceof Element => self::variablesOf($node),
                $node instanceof Comment, $node instanceof Text => Variable::names($node->text),
                default => [],
            })
            ->unique();

        return array_values($names->all());
    }

    /**
     * Names of the variables in an element and its contents.
     *
     * @return list<string>
     */
    private static function variablesOf(Element $element): array
    {
        if ($element->tag === 'mj-include') {
            return array_keys($element->data);
        }

        $names = Collection::make($element->attributes)
            ->push($element->html ?? '')
            ->flatMap(fn (string $text): array => Variable::names($text))
            ->merge(self::variables($element->children));

        return array_values($names->all());
    }

    /**
     * Names of the variables that a view uses.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function printed(array $names, string $blade): array
    {
        return array_values(Arr::where($names, fn (string $name): bool => Str::isMatch("~\\\${$name}\b~", $blade)));
    }

    /**
     * Check a file with CSS or HTML.
     */
    private function code(Source $source, string $contents, IncludeType $type): Conversion
    {
        Parser::code($contents);

        if ($this->syntax instanceof Syntax) {
            return self::language($source, $contents, $this->syntax, $type);
        }

        $expressions = Expression::all($contents);

        if ($type === IncludeType::Css) {
            return new Conversion($source, expressions: $expressions);
        }

        return new Conversion($source, expressions: self::unsupported($expressions), variables: Variable::names($contents));
    }

    /**
     * Check CSS or HTML written in a template language.
     */
    private static function language(Source $source, string $contents, Syntax $syntax, IncludeType $type): Conversion
    {
        $script = Script::read($contents, $syntax);
        $isFilled = $type !== IncludeType::Css;
        $document = new Document($isFilled ? [new Element('mj-raw', [], [], $script->contents, 1)] : []);
        $translation = Translator::translate($document, $script, $syntax);

        return new Conversion($source, expressions: $translation->unfilled(), variables: $translation->shared());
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
     * Lead an include to its file and pass on its variables.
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

        $conversion = $this->included[$included->path] ??= $this->read($included, $inclusion->type, $parent);

        if ($conversion->failure instanceof InvalidMjml) {
            throw InvalidMjml::failedInclude($inclusion);
        }

        return $element
            ->withAttribute('path', $included->pathFrom($source->folderIn($this->folder)))
            ->withData(Arr::mapWithKeys($conversion->variables, fn (string $name): array => [$name => "\${$name}"]));
    }
}
