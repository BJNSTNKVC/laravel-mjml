<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Parsing;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Parser
{
    /**
     * Tags with contents that are HTML rather than components.
     */
    private const array HTML = [
        'mj-accordion-text', 'mj-accordion-title', 'mj-breakpoint', 'mj-button', 'mj-carousel-image', 'mj-navbar-link',
        'mj-preview', 'mj-raw', 'mj-social-element', 'mj-style', 'mj-table', 'mj-text', 'mj-title', 'script', 'style',
        'textarea', 'title',
    ];

    /**
     * Pattern of the spaces MJML removes around contents.
     */
    private const string SPACES = '~^[\s\p{Z}\x{FEFF}]++|(?<![\s\p{Z}\x{FEFF}])[\s\p{Z}\x{FEFF}]++$~Du';

    /**
     * Nodes that are in no other one.
     *
     * @var list<Node>
     */
    private array $nodes = [];

    /**
     * Elements that are still open, from the outside in.
     *
     * @var list<OpenElement>
     */
    private array $open = [];

    /**
     * Number of those elements, by tag.
     *
     * @var array<string, int>
     */
    private array $counts = [];

    /**
     * Outermost of those elements that holds HTML.
     */
    private ?OpenElement $holder = null;

    /**
     * Mistakes found so far.
     *
     * @var list<Problem>
     */
    private array $problems = [];

    /**
     * Create a new parser instance.
     *
     * @param  Script|null  $script  Expressions with a mark in their place.
     */
    private function __construct(private readonly ?Script $script = null)
    {
        //
    }

    /**
     * Read the contents of an MJML file.
     */
    public static function parse(string $mjml): Document
    {
        self::checkEncoding($mjml);

        return (new self)->document(Token::all($mjml));
    }

    /**
     * Read an MJML file with marks for its expressions.
     */
    public static function script(Script $script): Document
    {
        self::checkEncoding($script->contents);

        return (new self($script))->document(Token::all($script->contents));
    }

    /**
     * Read the contents of a file with CSS or HTML.
     */
    public static function code(string $contents): string
    {
        self::checkEncoding($contents);

        return self::trim($contents);
    }

    /**
     * Make sure that contents can be read.
     */
    private static function checkEncoding(string $contents): void
    {
        if (! mb_check_encoding($contents, 'UTF-8')) {
            throw InvalidMjml::wrongEncoding();
        }
    }

    /**
     * Create the document some tokens make up.
     *
     * @param  list<Token>  $tokens
     */
    private function document(array $tokens): Document
    {
        foreach ($tokens as $token) {
            $holder = $this->holder;

            $this->read($token);

            if ($holder instanceof OpenElement && $this->holder === $holder) {
                $holder->write($token->source);
            }
        }

        while (($element = array_pop($this->open)) !== null) {
            $this->finish($element);
        }

        $problems = Collection::make($this->problems)
            ->sortBy('location', SORT_NATURAL)
            ->values()
            ->all();

        return new Document($this->nodes, $problems);
    }

    /**
     * Read a token.
     */
    private function read(Token $token): void
    {
        match (true) {
            $token->opened !== null => $this->open($token, $this->restore($token->opened)),
            $token->closed !== null => $this->close($token, $this->restore($token->closed)),
            $token->comment !== null => $this->add(new Comment($token->comment, $token->line)),
            $token->text !== null => $this->addText($token->text, $token->line),
            default => null,
        };
    }

    /**
     * Open an element, unless it can't have contents.
     */
    private function open(Token $token, string $tag): void
    {
        $element = new OpenElement($tag, $this->attributes($token, $tag), $token->line, $token->code);
        $holdsHtml = in_array($tag, self::HTML, true);

        if ($token->isEmpty || self::isVoid($tag)) {
            $this->add($element->close($holdsHtml ? '' : null));

            return;
        }

        $this->open[] = $element;
        $this->counts[$tag] = ($this->counts[$tag] ?? 0) + 1;

        if ($holdsHtml) {
            $this->holder ??= $element;
        }
    }

    /**
     * Attributes of a tag, unless it is in HTML.
     *
     * @return array<array-key, string>
     */
    private function attributes(Token $token, string $tag): array
    {
        if ($this->holder instanceof OpenElement) {
            return [];
        }

        $attributes = $token->attributes();

        foreach (array_keys($attributes) as $name) {
            if (Str::contains((string) $name, ['"', "'"])) {
                $this->report("Attribute {$name} has a quote in its name, so there is one missing or too many", $tag, $token->line);
            } elseif (Writer::rejects((string) $name)) {
                $this->report("Attribute {$name} has a name Blade can't read, so it is left out", $tag, $token->line);
            }
        }

        return $tag === 'mj-include'
            ? Arr::map($attributes, fn (string $value): string => $this->restore($value))
            : $attributes;
    }

    /**
     * Whether a tag never has contents.
     */
    private static function isVoid(string $tag): bool
    {
        // An include takes the place of what it loads and never holds anything. Some
        // files leave out its closing tag, just as they do with those of images in
        // HTML, so whatever comes after one still belongs to the element around.
        return $tag === 'mj-include' || Html::isVoid($tag);
    }

    /**
     * Close the innermost element with a tag.
     */
    private function close(Token $token, string $tag): void
    {
        if (($this->counts[$tag] ?? 0) === 0) {
            if (! $this->holder instanceof OpenElement && ! self::isVoid($tag)) {
                $this->report("</{$tag}> closes nothing", $tag, $token->line);
            }

            return;
        }

        while (($element = array_pop($this->open)) !== null) {
            if ($element->tag === $tag) {
                $this->finish($element, $token);

                break;
            }

            $this->finish($element);
        }
    }

    /**
     * Add an element that is no longer open.
     */
    private function finish(OpenElement $element, ?Token $closing = null): void
    {
        $this->counts[$element->tag]--;

        if ($this->holder instanceof OpenElement && $this->holder !== $element) {
            return;
        }

        $html = $this->holder === $element ? self::trim($element->html()) : null;

        $this->holder = null;
        $this->checkClosing($element, $closing, $html);
        $this->add($element->close($html));
    }

    /**
     * Report an element MJML finds no closing tag for.
     */
    private function checkClosing(OpenElement $element, ?Token $closing, ?string $html): void
    {
        $tag = $element->tag;
        $consequence = filled($html) ? ', so MJML leaves out its contents' : '';

        if (! $closing instanceof Token) {
            $this->report("{$tag} is never closed{$consequence}", $tag, $element->line);

            return;
        }

        // MJML looks for the exact closing tag of a text to know where its contents
        // end. It takes one in another case for the end of the element as well, but
        // then finds no contents to go with it and leaves the whole text out.
        if (filled($html) && ! Str::startsWith($closing->source, "</{$tag}")) {
            $written = Str::squish($closing->source);

            $this->report("{$tag} is closed by {$written}{$consequence}", $tag, $element->line);
        }
    }

    /**
     * Remember a mistake.
     */
    private function report(string $message, string $tag, int $line): void
    {
        $this->problems[] = new Problem($this->restore($message), $tag, "Line {$line}");
    }

    /**
     * Put the expressions back in place of their marks.
     */
    private function restore(string $text): string
    {
        return $this->script?->restore($text) ?? $text;
    }

    /**
     * Add a node to the innermost element, except in HTML.
     */
    private function add(Node $node): void
    {
        if ($this->holder instanceof OpenElement) {
            return;
        }

        $element = Arr::last($this->open);

        if ($element instanceof OpenElement) {
            $element->add($node);
        } else {
            $this->nodes[] = $node;
        }
    }

    /**
     * Add a text, unless there are only spaces.
     */
    private function addText(string $written, int $line): void
    {
        $text = self::trim($written);

        if ($text === '') {
            return;
        }

        $spaces = Str::before($written, $text);

        $this->add(new Text($text, $line + Str::substrCount($spaces, "\n")));
    }

    /**
     * Remove the spaces around contents.
     */
    private static function trim(string $contents): string
    {
        return Str::replaceMatches(self::SPACES, '', $contents) ?? Str::trim($contents);
    }
}
