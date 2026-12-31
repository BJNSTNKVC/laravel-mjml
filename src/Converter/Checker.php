<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Validation\Message;
use Bjnstnkvc\Mjml\Validation\Nesting;
use Bjnstnkvc\Mjml\Validation\Problem;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Compilers\ComponentTagCompiler;
use Illuminate\View\Component as BladeComponent;
use InvalidArgumentException;

class Checker
{
    /**
     * Mistakes found so far.
     *
     * @var list<Problem>
     */
    private array $problems = [];

    /**
     * Tags found so far that the app has no component for.
     *
     * @var list<string>
     */
    private array $missing = [];

    /**
     * Create a new checker instance.
     *
     * @param  bool  $isIncluded  Whether emails load the file instead of Blade.
     */
    private function __construct(private readonly bool $isIncluded)
    {
        //
    }

    /**
     * Check a file that becomes an email.
     */
    public static function email(Document $document): self
    {
        $checker = new self(isIncluded: false);
        $email = $document->email();

        $lacksBody = Collection::make($email->children)
            ->whereInstanceOf(Element::class)
            ->doesntContain(fn (Element $element): bool => in_array($element->tag, ['mj-body', 'mj-include'], true));

        if ($lacksBody) {
            $checker->report($email, Message::missingBody());
        }

        $checker->check([$email], null);

        return $checker;
    }

    /**
     * Check a file that emails load.
     *
     * @param  string|null  $parent  Tag of the component that includes it.
     */
    public static function included(Document $document, ?string $parent): self
    {
        $checker = new self(isIncluded: true);

        // Whatever a file has in a head of its own moves to the head of the email, no
        // matter where the file is included. That makes the head the only tag here
        // that is never in the wrong place, so we will check it without a parent.
        [$heads, $others] = Collection::make($document->nodes)
            ->partition(fn (Node $node): bool => $node instanceof Element && $node->tag === 'mj-head');

        $checker->check($heads->all(), null);
        $checker->check($others->all(), $document->isPartial() ? $parent : null);

        return $checker;
    }

    /**
     * Mistakes in the file.
     *
     * @return list<Problem>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Tags the app has no component for.
     *
     * @return list<string>
     */
    public function missing(): array
    {
        return array_values(Collection::make($this->missing)->unique()->all());
    }

    /**
     * Check nodes and everything inside them.
     *
     * @param  array<int, Node>  $nodes
     * @param  string|null  $parent  Tag of the component around them.
     * @param  bool  $isInHtml  Whether an HTML tag is between them.
     */
    private function check(array $nodes, ?string $parent, bool $isInHtml = false): void
    {
        foreach ($nodes as $node) {
            if (! $node instanceof Element) {
                continue;
            }

            if ($node->isComponent()) {
                $this->checkComponent($node, $parent);
                $this->check($node->children, $node->tag);
            } else {
                $this->checkHtml($node, $isInHtml ? null : $parent);
                $this->check($node->children, $parent, isInHtml: true);
            }
        }
    }

    /**
     * Check a component, apart from what is inside it.
     */
    private function checkComponent(Element $element, ?string $parent): void
    {
        $tag = $element->tag;

        if ($this->lacks($tag)) {
            $this->missing[] = $tag;
            $this->report($element, $this->isIncluded
                ? "{$tag} is not part of MJML and the app has registered no class for it, so emails leave it out"
                : "{$tag} is not part of MJML, and the app has no Blade component with that name");

            return;
        }

        $attributes = self::unknownAttributes($element);

        if ($attributes !== []) {
            $this->report($element, Message::unknownAttributes($attributes));
        }

        if ($parent !== null && Nesting::forbids($parent, $tag)) {
            $this->report($element, Message::misplaced($tag, $parent));
        }
    }

    /**
     * Check an HTML tag, apart from what is inside it.
     */
    private function checkHtml(Element $element, ?string $parent): void
    {
        if ($element->isBlade() && ! $this->isIncluded) {
            $this->report($element, "{$element->tag} is not part of MJML, so it is left out");

            return;
        }

        if ($parent !== null && Nesting::takesOnlyComponents($parent)) {
            $this->report($element, Message::unknownElement($element->tag));
        }
    }

    /**
     * Names of the attributes a component keeps but doesn't have.
     *
     * @return array<int, string>
     */
    private static function unknownAttributes(Element $element): array
    {
        $class = self::registered($element->tag);

        if (Nesting::lacks($element->tag) || ! is_subclass_of($class, Component::class)) {
            return [];
        }

        $names = Collection::make($element->attributes)
            ->keys()
            ->map(fn (int|string $name): string => (string) $name)
            ->filter(fn (string $name): bool => Writer::accepts($name));

        return $class::unknown($names->all());
    }

    /**
     * Whether the app has no component for a tag.
     */
    private function lacks(string $tag): bool
    {
        if ($this->isIncluded) {
            return ! is_subclass_of(self::registered($tag), BladeComponent::class);
        }

        $compiler = new ComponentTagCompiler(
            Blade::getClassComponentAliases(),
            Blade::getClassComponentNamespaces(),
            App::make(BladeCompiler::class),
        );

        try {
            $compiler->componentClass($tag);
        } catch (InvalidArgumentException) {
            return true;
        }

        return false;
    }

    /**
     * Class or view the app has registered for a tag.
     */
    private static function registered(string $tag): string
    {
        $class = Blade::getClassComponentAliases()[$tag] ?? '';

        return is_string($class) ? $class : '';
    }

    /**
     * Remember a mistake.
     */
    private function report(Element $element, string $message): void
    {
        $this->problems[] = new Problem($message, $element->tag, "Line {$element->line}");
    }
}
