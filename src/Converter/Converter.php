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
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Variables;
use Bjnstnkvc\Mjml\Converter\Translation\Translation;
use Bjnstnkvc\Mjml\Converter\Translation\Translator;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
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
     * @param  Syntax  $syntax  Template language the files are written in.
     */
    private function __construct(
        private readonly Filesystem $files,
        private readonly string $folder,
        private readonly Syntax $syntax,
    ) {
        //
    }

    /**
     * Convert emails and check the files they include.
     *
     * @param  list<Source>  $sources
     * @param  Syntax  $syntax  Template language the files are written in.
     * @return list<Conversion>
     *
     * @throws FileNotFoundException
     */
    public static function convert(Filesystem $files, array $sources, string $folder, Syntax $syntax = new Variables): array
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
        if ($isIncluded) {
            return $this->included($source, $contents, $parent);
        }

        $script = Script::read($contents, $this->syntax);
        $document = Parser::script($script);

        if ($document->isPartial()) {
            return $this->included($source, $contents, $parent);
        }

        $linked = $document->withNodes($this->link($source, $document->nodes, $parent));
        $translation = Translator::translate($linked->withoutBlade(), $script, $this->syntax);
        $checker = Checker::email($document);

        return new Conversion(
            source: $source,
            blade: Writer::write($translation),
            problems: self::problems($document, $checker),
            expressions: $translation->unsupported(),
            variables: $translation->variables,
            missing: $checker->missing(),
        );
    }

    /**
     * Check a file with components that emails load.
     *
     * @throws FileNotFoundException
     */
    private function included(Source $source, string $contents, ?string $parent): Conversion
    {
        // Emails load this file just as it is, and nothing in there knows the language
        // it is written in. We will check what the package is going to read, and
        // only fill in the variables that mean the same without the language.
        $document = Parser::parse($contents);
        $linked = $document->withNodes($this->link($source, $document->nodes, $parent));
        $translation = $this->translate($contents);

        return new Conversion(
            source: $source,
            problems: self::problems($document, Checker::included($document, $parent)),
            expressions: $translation->unfilled(),
            variables: self::variables(self::shared($linked), $translation->foreign()),
        );
    }

    /**
     * Check a file with CSS or HTML.
     */
    private function code(Source $source, string $contents, IncludeType $type): Conversion
    {
        Parser::code($contents);

        if ($type === IncludeType::Css) {
            return new Conversion($source, expressions: $this->translate($contents, isFilled: false)->unfilled());
        }

        $translation = $this->translate($contents);

        return new Conversion(
            source: $source,
            expressions: $translation->unfilled(),
            variables: self::variables([new Text($contents, 1)], $translation->foreign()),
        );
    }

    /**
     * Translate the contents of an included file as a single text.
     *
     * @param  bool  $isFilled  Whether emails fill in its variables.
     */
    private function translate(string $contents, bool $isFilled = true): Translation
    {
        $script = Script::read($contents, $this->syntax);
        $document = new Document($isFilled ? [new Element('mj-raw', [], [], $script->contents, 1)] : []);

        return Translator::translate($document, $script, $this->syntax);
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
     * @param  list<string>  $foreign  Names that mean something else in the nodes.
     * @return list<string>
     */
    private static function variables(array $nodes, array $foreign): array
    {
        $names = Collection::make($nodes)
            ->flatMap(fn (Node $node): array => match (true) {
                $node instanceof Element => self::variablesOf($node, $foreign),
                $node instanceof Comment, $node instanceof Text => array_diff(Variable::names($node->text), $foreign),
                default => [],
            })
            ->unique();

        return array_values($names->all());
    }

    /**
     * Names of the variables in an element and its contents.
     *
     * @param  list<string>  $foreign  Names that mean something else in the element.
     * @return list<string>
     */
    private static function variablesOf(Element $element, array $foreign): array
    {
        if ($element->tag === 'mj-include') {
            return array_keys($element->data);
        }

        $names = Collection::make($element->attributes)
            ->push($element->html ?? '')
            ->flatMap(fn (string $text): array => Variable::names($text))
            ->diff($foreign)
            ->merge(self::variables($element->children, $foreign));

        return array_values($names->all());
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
