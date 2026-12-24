<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Collection;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Symfony\Component\CssSelector\Exception\ExceptionInterface;

class Document
{
    /**
     * Pattern of the parts an email consists of.
     */
    private const string PARTS = <<<'REGEX'
        ~
            <!--.*?-->
            | </(?<closed>[a-z][\w:-]*)[^>]*>
            | (?<tag>
                <(?<name>(?<raw>(?:script|style|textarea|title)(?![\w:-]))|[a-z][\w:-]*)
                (?:"[^"]*"|'[^']*'|[^"'>])*+>
            )
            (?(<raw>)(?<contents>.*?(?=</\k<raw>|\z)))
            | [^<]++
            | <
        ~isx
        REGEX;

    /**
     * Tags that never have contents.
     */
    private const array VOID = [
        'area', 'base', 'basefont', 'br', 'col', 'command', 'embed', 'frame', 'hr', 'img', 'input', 'isindex', 'keygen',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    /**
     * Tags that end the paragraph before them.
     */
    private const array BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'details', 'div', 'dl', 'fieldset', 'figcaption', 'figure', 'footer',
        'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'main', 'nav', 'ol', 'p', 'pre', 'section', 'table', 'ul',
    ];

    /**
     * Tags that end when another starts, by the name of that one.
     */
    private const array ENDS = [
        'dd' => ['dd', 'dt'],
        'dt' => ['dd', 'dt'],
        'li' => ['li'],
        'tbody' => ['tbody', 'thead'],
        'td' => ['td', 'th', 'thead'],
        'tfoot' => ['tbody', 'thead'],
        'th' => ['td', 'th'],
        'tr' => ['td', 'th', 'tr'],
    ];

    /**
     * Attribute that holds the position of an element.
     */
    private const string POSITION = 'mjml-position';

    /**
     * Parts of the email, in order.
     *
     * @var list<string|Element>
     */
    private array $parts = [];

    /**
     * Search for elements in the document.
     */
    private readonly DOMXPath $path;

    /**
     * Converter of selectors to searches.
     */
    private readonly CssSelectorConverter $selectors;

    /**
     * Create a new document.
     */
    public function __construct(string $html)
    {
        $document = new DOMDocument;

        $this->path = new DOMXPath($document);
        $this->selectors = new CssSelectorConverter;

        preg_match_all(self::PARTS, $html, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $current = $document;

        foreach ($matches as $match) {
            if ($match['tag'] !== null) {
                $current = $this->open($current, $match['tag'], strtolower((string) $match['name']));
                $this->parts[] = (string) $match['contents'];

                continue;
            }

            $this->parts[] = (string) $match[0];

            if ($match['closed'] !== null) {
                $current = self::close($current, strtolower($match['closed']));
            } elseif (! str_starts_with((string) $match[0], '<!')) {
                // Only ":empty" looks at text, and whether there is any is all it asks. We
                // will leave a space instead of the text itself, which spares us from
                // finding out what the document makes of its entities and encoding.
                $current->appendChild($document->createTextNode(' '));
            }
        }
    }

    /**
     * Elements a selector matches.
     *
     * @return list<Element>
     */
    public function select(string $selector): array
    {
        $elements = [];

        foreach ($this->nodes($selector) as $node) {
            $element = $this->element($node);

            if ($element instanceof Element) {
                $elements[] = $element;
            }
        }

        return $elements;
    }

    /**
     * Give an attribute to the elements a selector matches.
     */
    public function set(string $selector, string $name, string $value): void
    {
        foreach ($this->nodes($selector) as $node) {
            $this->element($node)?->set($name, $value);

            self::describe($node, strtolower($name), $value);
        }
    }

    /**
     * Write the email with what its elements were given.
     */
    public function toHtml(): string
    {
        return Collection::make($this->parts)
            ->map(fn (string|Element $part): string => is_string($part) ? $part : $part->toHtml())
            ->implode('');
    }

    /**
     * Nodes a selector matches.
     *
     * @return list<DOMElement>
     */
    private function nodes(string $selector): array
    {
        $selector = Syntax::splitNegations($selector);

        try {
            $path = $this->selectors->toXPath($selector);
        } catch (ExceptionInterface) {
            return [];
        }

        $nodes = [];

        foreach ($this->path->query($path, $this->path->document) ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * Let selectors find a node by an attribute.
     */
    private static function describe(DOMElement $node, string $name, string $value): void
    {
        if (preg_match('~^(?!xmlns$)[a-z_][\w.-]*$~D', $name) === 1) {
            $node->setAttribute($name, $value);
        }
    }

    /**
     * Add an element and return where the next part goes.
     */
    private function open(DOMNode $current, string $tag, string $name): DOMNode
    {
        $ends = in_array($name, self::BLOCKS, true) ? ['p'] : self::ENDS[$name] ?? [];

        while ($current instanceof DOMElement && $current->parentNode instanceof DOMNode && in_array($current->tagName, $ends, true)) {
            $current = $current->parentNode;
        }

        $element = new Element($name, $tag, $current instanceof DOMElement ? $this->element($current) : null);
        $node = $this->path->document->createElement($name);

        foreach ($element->attributes() as $attribute => $value) {
            self::describe($node, (string) $attribute, $value);
        }

        $node->setAttribute(self::POSITION, (string) count($this->parts));
        $current->appendChild($node);

        $this->parts[] = $element;

        return in_array($name, self::VOID, true) ? $current : $node;
    }

    /**
     * Leave an element, ignoring closing tags without an opening one.
     */
    private static function close(DOMNode $current, string $name): DOMNode
    {
        $node = $current;

        while ($node instanceof DOMElement && $node->tagName !== $name) {
            $node = $node->parentNode;
        }

        return $node instanceof DOMElement && $node->parentNode instanceof DOMNode ? $node->parentNode : $current;
    }

    /**
     * Element that a node of the document stands for.
     */
    private function element(DOMElement $node): ?Element
    {
        $part = $this->parts[(int) $node->getAttribute(self::POSITION)] ?? null;

        return $part instanceof Element ? $part : null;
    }
}
