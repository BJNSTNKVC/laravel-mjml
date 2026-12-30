<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Writing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Directive;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Translation\Printer;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Translation;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Helpers\Tags;
use Bjnstnkvc\Mjml\Helpers\Value;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Writer
{
    /**
     * Number of characters a line has room for.
     */
    private const int WIDTH = 120;

    /**
     * Spaces in front of a line per tag around it.
     */
    private const string INDENT = '    ';

    /**
     * Pattern of the attribute names Blade can read.
     */
    private const string NAME = '~^[\w.-]+$~D';

    /**
     * Pattern of HTML that shows its spaces to readers.
     */
    private const string PREFORMATTED = '~<(?:pre|textarea)\b|white-space~i';

    /**
     * Directive that lets a view check values.
     */
    private const string CHECKS = "@use('".Value::class."')";

    /**
     * Create a new writer instance.
     *
     * @param  Printer|null  $printer  Printer of what is written in another template language.
     */
    private function __construct(private readonly ?Printer $printer = null)
    {
        //
    }

    /**
     * Write the email of a document as a Blade view.
     */
    public static function write(Document $document): string
    {
        return (new self)->document($document);
    }

    /**
     * Write a translated email as a Blade view.
     */
    public static function translation(Translation $translation): string
    {
        $view = (new self(new Printer($translation)))->document($translation->document);

        return $translation->checksValues() ? self::CHECKS."\n{$view}" : $view;
    }

    /**
     * Whether Blade can read an attribute with a name.
     */
    public static function accepts(string $name): bool
    {
        return Str::isMatch(self::NAME, $name);
    }

    /**
     * Whether Blade can't read an attribute with a name.
     */
    public static function rejects(string $name): bool
    {
        return ! self::accepts($name);
    }

    /**
     * Write a document, without the texts outside of its email.
     */
    private function document(Document $document): string
    {
        $email = $document->email();

        $nodes = Collection::make($document->nodes)->flatMap(fn (Node $node): array => match (true) {
            $node instanceof Comment => [new Directive(new Note($this->restore($node->text)), $node->line)],
            $node instanceof Text => $this->printer?->notes($node) ?? [],
            $node === $email, $node instanceof Directive => [$node],
            default => [],
        });

        return $this->nodes(array_values($nodes->all()), 0)."\n";
    }

    /**
     * Write nodes, with those in blocks indented further.
     *
     * @param  list<Node>  $nodes
     */
    private function nodes(array $nodes, int $depth): string
    {
        $lines = [];

        foreach ($nodes as $node) {
            $statement = $node instanceof Directive ? $node->statement : null;

            if ($statement?->closesBlock() === true) {
                $depth--;
            }

            $lines[] = $this->node($node, $depth);

            if ($statement?->opensBlock() === true) {
                $depth++;
            }
        }

        return Collection::make($lines)->implode("\n");
    }

    /**
     * Write a node and everything inside it.
     */
    private function node(Node $node, int $depth): string
    {
        return match (true) {
            $node instanceof Element => $this->element($node, $depth),
            $node instanceof Comment => self::indent($this->comment($node->text), $depth),
            $node instanceof Text => self::indent($this->text($node->text), $depth),
            $node instanceof Directive => Str::repeat(self::INDENT, $depth).$node->statement->toBlade(),
            default => '',
        };
    }

    /**
     * Write an element and everything inside it.
     */
    private function element(Element $element, int $depth): string
    {
        $isComponent = $element->isComponent();
        $name = $this->text($element->tag);
        $tag = $isComponent && Tags::disabled() ? "x-{$name}" : $name;
        $margin = Str::repeat(self::INDENT, $depth);
        $contents = $this->contents($element, $depth + 1);

        if ($contents === '' && ($isComponent || Html::isVoid($element->tag))) {
            return $margin.$this->opening($tag, $element, $margin, ' />');
        }

        $opening = $margin.$this->opening($tag, $element, $margin, '>');
        $line = $opening.Str::ltrim($contents, ' ')."</{$tag}>";
        $hasOnlyText = Collection::make($element->children)->every(fn (Node $child): bool => $child instanceof Text);

        if ($hasOnlyText && self::fits($line)) {
            return $line;
        }

        return "{$opening}\n{$contents}\n{$margin}</{$tag}>";
    }

    /**
     * Write everything inside an element.
     */
    private function contents(Element $element, int $depth): string
    {
        if ($element->html !== null) {
            return $this->html($element->html, $depth);
        }

        return $this->nodes($element->children, $depth);
    }

    /**
     * Write HTML so that Blade only fills in variables.
     */
    private function html(string $html, int $depth): string
    {
        $needsBlade = Script::isIn($html) || Str::contains($html, ['{{', '{!!', '<?', '@endverbatim']);

        if ($needsBlade || Escaper::findsNoComponents($html)) {
            return self::indent($this->text($html), $depth);
        }

        $margin = Str::repeat(self::INDENT, $depth);
        $contents = self::indent($html, $depth + 1);

        return "{$margin}@verbatim\n{$contents}\n{$margin}@endverbatim";
    }

    /**
     * Write an opening tag, over several lines when long.
     */
    private function opening(string $tag, Element $element, string $margin, string $end): string
    {
        $isCompiled = Escaper::findsComponents("<{$tag}");

        $attributes = Collection::make($element->attributes)
            ->filter(fn (string $value, int|string $name): bool => self::accepts((string) $name))
            ->map(fn (string $value, int|string $name): string => $name.'='.self::quote(
                $isCompiled ? $this->attribute($value) : $this->text($value),
            ))
            ->merge(self::data($element->data));

        $line = Collection::make(["<{$tag}", ...$attributes])->implode(' ').$end;

        if ($attributes->count() < 2 || self::fits($margin.$line)) {
            return $line;
        }

        $lines = $attributes
            ->map(fn (string $attribute): string => $margin.self::INDENT.$attribute)
            ->implode("\n");

        return "<{$tag}\n{$lines}\n{$margin}".Str::ltrim($end);
    }

    /**
     * Write HTML or CSS in which only expressions run.
     */
    private function text(string $html): string
    {
        return match (true) {
            ! $this->printer instanceof Printer => Escaper::html($html),
            Str::isMatch(self::PREFORMATTED, $html) => $this->printer->preformatted($html),
            default => $this->printer->html($html),
        };
    }

    /**
     * Put the expressions back in a text.
     */
    private function restore(string $text): string
    {
        return $this->printer?->restore($text) ?? $text;
    }

    /**
     * Write a component's attribute in which only expressions run.
     */
    private function attribute(string $value): string
    {
        return $this->printer?->attribute($value) ?? Escaper::attribute($value);
    }

    /**
     * Write the attribute with the values an include passes on.
     *
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private static function data(array $data): array
    {
        if ($data === []) {
            return [];
        }

        $values = Collection::make($data)
            ->map(fn (string $value, string $name): string => "'{$name}' => {$value}")
            ->implode(', ');

        return [":data=\"[{$values}]\""];
    }

    /**
     * Write the value of an attribute between quotes.
     */
    private static function quote(string $value): string
    {
        if (Str::contains($value, '"') && Str::doesntContain($value, "'")) {
            return "'{$value}'";
        }

        return '"'.Str::replace('"', '&quot;', $value).'"';
    }

    /**
     * Write a comment, for Blade when it holds components.
     */
    private function comment(string $text): string
    {
        $source = $this->restore($text);

        // Blade also compiles the components in an HTML comment, so those that were
        // taken out of an email this way would take part in it again. A comment of
        // Blade leaves them out, and doesn't send them to the readers either.
        return Escaper::findsComponents($source) ? (new Note($source))->toBlade() : "<!--{$this->text($text)}-->";
    }

    /**
     * Move contents to the depth of the tag around them.
     */
    private static function indent(string $contents, int $depth): string
    {
        if ($contents === '') {
            return '';
        }

        $margin = Str::repeat(self::INDENT, $depth);
        $unified = Str::replace(["\r\n", "\r"], "\n", $contents);

        if (Str::isMatch(self::PREFORMATTED, $unified)) {
            return $margin.$unified;
        }

        $lines = Str::of($unified)->explode("\n");
        $excess = self::margin($lines->skip(1));

        return $lines
            ->map(fn (string $line, int $index): string => $index === 0 ? $line : Str::substr($line, $excess))
            ->map(fn (string $line): string => Str::trim($line, Html::SPACES) === '' ? '' : $margin.$line)
            ->implode("\n");
    }

    /**
     * Number of spaces all lines start with.
     *
     * @param  Collection<int, string>  $lines
     */
    private static function margin(Collection $lines): int
    {
        return (int) $lines
            ->reject(fn (string $line): bool => Str::trim($line, Html::SPACES) === '')
            ->map(fn (string $line): int => Str::length(Str::match('~^[ \t]*~', $line)))
            ->min();
    }

    /**
     * Whether markup is a single line that isn't too long.
     */
    private static function fits(string $markup): bool
    {
        return Str::doesntContain($markup, "\n") && Str::length($markup) <= self::WIDTH;
    }
}
