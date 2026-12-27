<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Bjnstnkvc\Mjml\View\Component;

class Problem
{
    /**
     * Create a new problem instance.
     *
     * @param  string  $message  What is wrong.
     * @param  string  $tag  Tag of the component it is about.
     * @param  string  $location  Line and path of the view.
     */
    public function __construct(
        public readonly string $message,
        public readonly string $tag,
        public readonly string $location = '',
    ) {
        //
    }

    /**
     * Problem with a component, at the place it was written.
     */
    public static function with(Component $component, string $message): self
    {
        $location = $component->location()?->toString($component->componentName) ?? '';

        return new self($message, $component->componentName, $location);
    }

    /**
     * Same problem, with the path of its file.
     */
    public function in(string $path): self
    {
        $name = Location::name($path);

        return new self($this->message, $this->tag, "{$this->location} of {$name}");
    }

    /**
     * Write the problem as MJML does.
     */
    public function toString(): string
    {
        $place = $this->location === '' ? $this->tag : "{$this->location} ({$this->tag})";

        return "{$place} — {$this->message}";
    }
}
