<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Rendered;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Validation\Location;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\View\Component as BladeComponent;

class Builder
{
    /**
     * Create a new builder instance.
     *
     * @param  string  $file  Path of the file the nodes are from.
     */
    public function __construct(private readonly string $file = '')
    {
        //
    }

    /**
     * Render nodes as Blade renders the same markup.
     *
     * @param  list<Node>  $nodes
     */
    public function build(array $nodes): string
    {
        return Collection::make($nodes)
            ->map(fn (Node $node): string => match (true) {
                $node instanceof Element => $this->element($node),
                $node instanceof Comment => "<!--{$node->text}-->",
                $node instanceof Text => $node->text,
                $node instanceof Rendered => $node->html,
                default => '',
            })
            ->implode("\n");
    }

    /**
     * Render an element and everything inside it.
     */
    private function element(Element $element): string
    {
        $contents = $element->html ?? $this->build($element->children);
        $class = Blade::getClassComponentAliases()[$element->tag] ?? null;

        if (is_string($class) && is_subclass_of($class, BladeComponent::class)) {
            return $this->component($class, $element, $contents);
        }

        return Html::isVoid($element->tag) ? "<{$element->tag}>" : "<{$element->tag}>{$contents}</{$element->tag}>";
    }

    /**
     * Render a component as a compiled view does.
     *
     * @param  class-string<BladeComponent>  $class
     */
    private function component(string $class, Element $element, string $contents): string
    {
        $component = $class::resolve($element->attributes);
        $component->withName($element->tag);

        View::startComponent($component->resolveView(), $component->data());

        $component->withAttributes(Arr::except($element->attributes, $class::ignoredParameterNames()));

        if ($component instanceof Component) {
            $component->writtenAt(Location::inFile($this->file, $element->line));
        }

        echo $contents;

        return View::renderComponent();
    }
}
