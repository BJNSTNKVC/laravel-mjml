<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use BackedEnum;
use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Stringable;

readonly class Filler
{
    /**
     * Create a new filler instance.
     *
     * @param  array<array-key, mixed>  $data  Values of the variables, by name.
     */
    public function __construct(private array $data = [])
    {
        //
    }

    /**
     * Fill in the variables of nodes and everything inside them.
     *
     * @param  list<Node>  $nodes
     * @return list<Node>
     */
    public function nodes(array $nodes): array
    {
        if ($this->data === []) {
            return $nodes;
        }

        return array_values(Arr::map($nodes, fn (Node $node): Node => match (true) {
            $node instanceof Element => $this->element($node),
            $node instanceof Comment => new Comment($this->text($node->text), $node->line),
            $node instanceof Text => new Text($this->text($node->text), $node->line),
            default => $node,
        }));
    }

    /**
     * Fill in the variables of a text.
     */
    public function text(string $text): string
    {
        return preg_replace_callback(
            '~'.Variable::PLACEHOLDER.'~i',
            fn (array $match): string => $this->placeholder($match[0]),
            $text,
        ) ?? throw InvalidMjml::unreadable();
    }

    /**
     * Fill in the variables of an element and its contents.
     */
    private function element(Element $element): Element
    {
        // The path of an include decides which file of the app ends up in an email.
        // Values can come from users, who would then be able to pick any of them,
        // so we will only ever load the files that a developer has written.
        if ($element->tag === 'mj-include') {
            return $element;
        }

        return new Element(
            tag: $element->tag,
            attributes: Arr::map($element->attributes, fn (string $value): string => $this->text($value)),
            children: $this->nodes($element->children),
            html: $element->html === null ? null : $this->text($element->html),
            line: $element->line,
        );
    }

    /**
     * Value of a placeholder, or the placeholder without one.
     */
    private function placeholder(string $placeholder): string
    {
        $variable = Variable::read($placeholder);

        if (! Arr::exists($this->data, $variable->name)) {
            return $placeholder;
        }

        $value = $variable->value($this->data);

        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return match (true) {
            $value instanceof Htmlable => $value->toHtml(),
            $value === null, is_scalar($value), $value instanceof Stringable => self::print((string) $value, $variable),
            default => throw InvalidMjml::unprintable($placeholder),
        };
    }

    /**
     * Print a value, escaped unless it is HTML.
     */
    private static function print(string $value, Variable $variable): string
    {
        return $variable->isHtml ? $value : e($value);
    }
}
