<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Writing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Helpers\Tags;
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
     * Write the email of a document as a Blade view.
     */
    public static function write(Document $document): string
    {
        $email = $document->email();

        return Collection::make($document->nodes)
            ->map(fn (Node $node): ?string => match (true) {
                $node === $email => self::element($email, 0),
                $node instanceof Comment => self::note($node->text),
                default => null,
            })
            ->whereNotNull()
            ->map(fn (string $part): string => "{$part}\n")
            ->implode('');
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
     * Write a node and everything inside it.
     */
    private static function node(Node $node, int $depth): string
    {
        return match (true) {
            $node instanceof Element => self::element($node, $depth),
            $node instanceof Comment => self::indent(self::comment($node->text), $depth),
            $node instanceof Text => self::indent(Escaper::html($node->text), $depth),
            default => '',
        };
    }

    /**
     * Write an element and everything inside it.
     */
    private static function element(Element $element, int $depth): string
    {
        $isComponent = $element->isComponent();
        $name = Escaper::html($element->tag, withVariables: false);
        $tag = $isComponent && Tags::disabled() ? "x-{$name}" : $name;
        $margin = Str::repeat(self::INDENT, $depth);
        $contents = self::contents($element, $depth + 1);

        if ($contents === '' && ($isComponent || Html::isVoid($element->tag))) {
            return $margin.self::opening($tag, $element, $margin, ' />');
        }

        $opening = $margin.self::opening($tag, $element, $margin, '>');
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
    private static function contents(Element $element, int $depth): string
    {
        if ($element->html !== null) {
            return self::html($element->html, $depth);
        }

        return Collection::make($element->children)
            ->map(fn (Node $child): string => self::node($child, $depth))
            ->implode("\n");
    }

    /**
     * Write HTML so that Blade only fills in variables.
     */
    private static function html(string $html, int $depth): string
    {
        $needsBlade = Str::contains($html, ['{{', '{!!', '<?', '@endverbatim', '@endphp']);

        if ($needsBlade || Escaper::findsNoComponents($html)) {
            return self::indent(Escaper::html($html), $depth);
        }

        $margin = Str::repeat(self::INDENT, $depth);
        $contents = self::indent($html, $depth + 1);

        return "{$margin}@verbatim\n{$contents}\n{$margin}@endverbatim";
    }

    /**
     * Write an opening tag, over several lines when long.
     */
    private static function opening(string $tag, Element $element, string $margin, string $end): string
    {
        $isCompiled = Escaper::findsComponents("<{$tag}");

        $attributes = Collection::make($element->attributes)
            ->filter(fn (string $value, int|string $name): bool => self::accepts((string) $name))
            ->map(fn (string $value, int|string $name): string => $name.'='.self::quote(
                $isCompiled ? Escaper::attribute($value) : Escaper::html($value),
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
     * Write the attribute with the variables an include passes on.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private static function data(array $names): array
    {
        if ($names === []) {
            return [];
        }

        $values = Collection::make($names)
            ->map(fn (string $name): string => "'{$name}' => \${$name}")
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
    private static function comment(string $text): string
    {
        // Blade also compiles the components in an HTML comment, so those that were
        // taken out of an email this way would take part in it again. A comment of
        // Blade leaves them out, and doesn't send them to the readers either.
        return Escaper::findsComponents($text) ? self::note($text) : '<!--'.Escaper::html($text).'-->';
    }

    /**
     * Write a comment that stays in the view.
     */
    private static function note(string $text): string
    {
        $contents = Str::replaceMatches(['~--}}~', '~@(?=(?:end)?verbatim|endphp)~'], ['-- }}', '@ '], $text);

        return "{{--{$contents}--}}";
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
