<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Nodes;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

readonly class Element extends Node
{
    /**
     * Pattern of the tags that are components.
     */
    private const string COMPONENT = '~^mj(?:ml$|-)~D';

    /**
     * Pattern of the tags that Blade reads as components.
     */
    private const string BLADE = '~^x[-:]~';

    /**
     * Create a new element instance.
     *
     * @param  string  $tag  Name of the tag, in lower case.
     * @param  array<array-key, string>  $attributes  Values as written, by name.
     * @param  list<Node>  $children  Nodes directly inside it.
     * @param  string|null  $html  Contents of a tag that holds HTML.
     * @param  int  $line  Line of the file it starts on.
     * @param  array<string, string>  $data  PHP expressions an include passes on, by variable name.
     */
    public function __construct(
        public string $tag,
        public array $attributes,
        public array $children,
        public ?string $html,
        int $line,
        public array $data = [],
    ) {
        parent::__construct($line);
    }

    /**
     * Whether it is a component rather than HTML.
     */
    public function isComponent(): bool
    {
        return Str::isMatch(self::COMPONENT, $this->tag);
    }

    /**
     * Whether Blade reads it as a component of the app.
     */
    public function isBlade(): bool
    {
        return Str::isMatch(self::BLADE, $this->tag);
    }

    /**
     * Copy the element with another value for an attribute.
     */
    public function withAttribute(string $name, string $value): self
    {
        return $this->withAttributes([...$this->attributes, $name => $value]);
    }

    /**
     * Copy the element with other attributes.
     *
     * @param  array<array-key, string>  $attributes
     */
    public function withAttributes(array $attributes): self
    {
        return new self($this->tag, $attributes, $this->children, $this->html, $this->line, $this->data);
    }

    /**
     * Copy the element with other values to pass on.
     *
     * @param  array<string, string>  $data
     */
    public function withData(array $data): self
    {
        // MJML has no such attribute and leaves out whatever is in it. The component
        // does have one and only takes an array, so any text that is still in the
        // file would be an error there. We will leave it out here just the same.
        $attributes = Arr::where($this->attributes, fn (string $value, int|string $name): bool => $name !== 'data');

        return new self($this->tag, $attributes, $this->children, $this->html, $this->line, $data);
    }

    /**
     * Copy the element with other HTML inside it.
     */
    public function withHtml(string $html): self
    {
        return new self($this->tag, $this->attributes, $this->children, $html, $this->line, $this->data);
    }

    /**
     * Copy the element with other nodes inside it.
     *
     * @param  list<Node>  $children
     */
    public function withChildren(array $children): self
    {
        return new self($this->tag, $this->attributes, $children, $this->html, $this->line, $this->data);
    }
}
