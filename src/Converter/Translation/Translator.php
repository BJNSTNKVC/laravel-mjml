<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Contracts\Node;
use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Nodes\Comment;
use Bjnstnkvc\Mjml\Converter\Nodes\Directive;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Piece;
use Bjnstnkvc\Mjml\Converter\Nodes\Text;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Block;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Converter\Writing\Escaper;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class Translator
{
    /**
     * What became of the supported expressions so far, by mark.
     *
     * @var array<int, Statement>
     */
    private array $statements = [];

    /**
     * Names of the variables found so far.
     *
     * @var list<string>
     */
    private array $variables = [];

    /**
     * Names of those that includes need, so far.
     *
     * @var list<string>
     */
    private array $passed = [];

    /**
     * Marks in comments that readers never get.
     *
     * @var list<int>
     */
    private array $hidden = [];

    /**
     * Create a new translator instance.
     */
    private function __construct(
        private readonly Script $script,
        private readonly Syntax $syntax,
    ) {
        //
    }

    /**
     * Translate the expressions in a file.
     */
    public static function translate(Document $document, Script $script, Syntax $syntax): Translation
    {
        // A loop sets a variable that stays around after it, where Blade would then
        // print it in place of the one that the email got. We will find out which
        // ones it gets first, so that none of the loops take the name of those.
        $variables = (new self($script, $syntax))->document($document, Scope::email())->variables;

        return (new self($script, $syntax))->document($document, Scope::email($variables));
    }

    /**
     * Translate a document.
     */
    private function document(Document $document, Scope $scope): Translation
    {
        $nodes = $this->nodes($document->nodes, $scope, isOutside: true);

        return new Translation(
            document: $document->withNodes($nodes),
            script: $this->script,
            statements: $this->statements,
            variables: array_values(Arr::where(
                $this->variables,
                fn (string $name, int $index): bool => array_search($name, $this->variables, true) === $index,
            )),
            passed: $this->passed,
            hidden: $this->hidden,
        );
    }

    /**
     * Translate nodes next to each other.
     *
     * @param  list<Node>  $nodes
     * @param  bool  $isOutside  Whether they are in no other node.
     * @return list<Node>
     */
    private function nodes(array $nodes, Scope $scope, bool $isOutside = false): array
    {
        $pieces = Collection::make($nodes)->flatMap(fn (Node $node): array => $this->cut($node))->all();
        $translated = [];

        $items = Arr::map($pieces, fn (Node $node): Node|int => $node instanceof Piece ? $node->mark ?? $node : $node);

        $this->walk($items, $scope, function (Node $node, Scope $scope, int $index) use (&$translated, $isOutside): void {
            $translated[$index] = $this->node($node, $scope, $isOutside);
        });

        return $this->join(Arr::map($pieces, fn (Node $node, int $index): Node => $translated[$index] ?? $this->directive($node)));
    }

    /**
     * Cut a node where blocks go on outside of it.
     *
     * @return list<Node>
     */
    private function cut(Node $node): array
    {
        $contents = match (true) {
            $node instanceof Text => $node->text,
            $node instanceof Element && $node->tag === 'mj-raw' => $node->html ?? '',
            default => '',
        };

        $outline = new Outline($this->roles($this->script->marks($contents)));
        $parts = $this->script->split($contents);
        $isWhole = Collection::make($parts)->doesntContain(fn (int|string $part): bool => is_int($part) && $outline->isLoose($part));

        if ($isWhole || (! $node instanceof Text && ! $node instanceof Element)) {
            return [$node];
        }

        $pieces = Arr::map($parts, fn (int|string $part): Piece => new Piece(
            origin: $node,
            contents: is_int($part) ? Script::mark($part) : $part,
            mark: is_int($part) && $outline->isLoose($part) ? $part : null,
        ));

        return self::merge($pieces);
    }

    /**
     * Merge the pieces between those that are a mark.
     *
     * @param  array<int, Piece>  $pieces
     * @return list<Node>
     */
    private static function merge(array $pieces): array
    {
        $merged = [];

        foreach ($pieces as $piece) {
            $last = Arr::last($merged);

            if ($last instanceof Piece && $last->mark === null && $piece->mark === null) {
                array_pop($merged);

                $piece = $last->append($piece);
            }

            $merged[] = $piece;
        }

        return $merged;
    }

    /**
     * Join the pieces that are left into nodes.
     *
     * @param  array<int, Node>  $nodes
     * @return list<Node>
     */
    private function join(array $nodes): array
    {
        $joined = [];

        foreach ($nodes as $node) {
            $last = Arr::last($joined);

            if ($node instanceof Piece && $last instanceof Piece && $last->origin === $node->origin) {
                array_pop($joined);

                $node = $last->append($node);
            }

            $joined[] = $node;
        }

        $whole = Collection::make($joined)
            ->map(fn (Node $node): ?Node => $node instanceof Piece ? $node->toNode() : $node)
            ->whereNotNull();

        return array_values($whole->all());
    }

    /**
     * Create the directive for a piece, when there is one.
     */
    private function directive(Node $node): Node
    {
        $statement = $node instanceof Piece && $node->mark !== null ? $this->statements[$node->mark] ?? null : null;

        return $statement instanceof Statement ? new Directive($statement, $node->line) : $node;
    }

    /**
     * Translate a node and everything inside it.
     */
    private function node(Node $node, Scope $scope, bool $isOutside): Node
    {
        match (true) {
            $isOutside && ($node instanceof Piece || $node instanceof Text) => $this->notes($node, $scope),
            $node instanceof Piece => $this->text($node->contents, $scope),
            $node instanceof Text => $this->text($node->text, $scope),
            $node instanceof Comment => $this->comment($node->text, $scope, $isOutside),
            default => null,
        };

        return $node instanceof Element ? $this->element($node, $scope) : $node;
    }

    /**
     * Translate an element and everything inside it.
     */
    private function element(Element $element, Scope $scope): Element
    {
        if ($element->tag === 'mj-include') {
            return $element->withData($this->data(array_keys($element->data), $scope));
        }

        $attributes = Arr::where($element->attributes, fn (string $value, int|string $name): bool => Writer::accepts((string) $name));

        foreach ($attributes as $value) {
            $this->text($value, $scope, isInline: $element->isComponent());
        }

        $this->text($element->html ?? '', $scope);

        return $element->withChildren($this->nodes($element->children, $scope));
    }

    /**
     * Translate a comment, unless it stays in the view.
     */
    private function comment(string $text, Scope $scope, bool $isOutside): void
    {
        if ($isOutside || Escaper::findsComponents($this->script->restore($text))) {
            $this->hidden = [...$this->hidden, ...$this->script->marks($text)];
        } else {
            $this->text($text, $scope);
        }
    }

    /**
     * Translate only the notes in a text.
     */
    private function notes(Piece|Text $node, Scope $scope): void
    {
        $contents = $node instanceof Piece ? $node->contents : $node->text;

        foreach ($this->script->marks($contents) as $mark) {
            $statement = $this->read($mark, $scope);

            if ($statement instanceof Note) {
                $this->add($mark, $statement);
            }
        }
    }

    /**
     * Find the values that an include passes on.
     *
     * @param  list<string>  $names
     * @return array<string, string>
     */
    private function data(array $names, Scope $scope): array
    {
        $data = [];

        foreach ($names as $name) {
            $value = $scope->find($name);

            if ($value instanceof Reference) {
                $data[$name] = $value->php();
                $this->variables = [...$this->variables, ...$value->variables];
                $this->passed = [...$this->passed, ...$value->variables];
            }
        }

        return $data;
    }

    /**
     * Translate the expressions in a text.
     *
     * @param  bool  $isInline  Whether Blade runs no directives in it.
     */
    private function text(string $text, Scope $scope, bool $isInline = false): void
    {
        $this->walk($this->script->marks($text), $scope, isInline: $isInline);
    }

    /**
     * Translate expressions, each in its own scope.
     *
     * @param  array<int, Node|int>  $items  Marks of the expressions, and nodes between them.
     * @param  (callable(Node, Scope, int): void)|null  $visit  Translates such a node.
     * @param  bool  $isInline  Whether Blade runs no directives in there.
     */
    private function walk(array $items, Scope $scope, ?callable $visit = null, bool $isInline = false): void
    {
        $marks = array_filter($items, is_int(...));
        $outline = new Outline($this->roles($marks));

        /** @var array<int, Scope> $scopes */
        $scopes = [];

        foreach ($items as $index => $item) {
            if ($item instanceof Node) {
                if ($visit !== null) {
                    $visit($item, $scope, $index);
                }

                continue;
            }

            $block = $outline->block($item);

            if ($block !== null) {
                $statement = $this->block($block, $scope, $isInline);
                $outer = $statement instanceof Block ? $scope : $scope->unknown();

                // Other parts of a block and what follows it are no longer in the scope
                // of its first part. Without a translation nobody knows what the names
                // in the other parts refer to either, though they do after its end.
                foreach (array_slice($block, 1, -1) as $mark) {
                    $scopes[$mark] = $outer;
                }

                $scopes[Arr::last($block)] = $scope;
                $scope = $statement instanceof Block ? $statement->scope : $outer;
            } elseif (Arr::exists($scopes, $item)) {
                $scope = $scopes[$item];
            } elseif ($outline->isUnfinished($item)) {
                $scope = $this->unfinished($item, $scope);
            } elseif (! $outline->isLoose($item)) {
                $this->alone($item, $scope);
            }
        }

        $this->addKeys($outline, $marks);
    }

    /**
     * Translate an expression that belongs to no block.
     */
    private function alone(int $mark, Scope $scope): void
    {
        $statement = $this->read($mark, $scope);

        if ($statement instanceof Statement && ! $statement->isDirective()) {
            $this->add($mark, $statement);
        }
    }

    /**
     * Translate the expressions a block consists of.
     *
     * @param  non-empty-list<int>  $marks
     */
    private function block(array $marks, Scope $scope, bool $isInline): ?Block
    {
        $block = $this->read($marks[0], $scope);

        if (! $block instanceof Block || ($isInline && ! $block instanceof Condition)) {
            return null;
        }

        $others = Arr::map(array_slice($marks, 1, -1), fn (int $mark): ?Statement => $this->read($mark, $scope));
        $statements = $block->complete(array_values($others));

        if ($statements === null) {
            return null;
        }

        foreach ($marks as $index => $mark) {
            $this->add($mark, $statements[$index]);
        }

        return $block;
    }

    /**
     * Scope of what comes after a block that never ends.
     */
    private function unfinished(int $mark, Scope $scope): Scope
    {
        $statement = $this->read($mark, $scope);

        return $statement instanceof Condition && $statement->scope === $scope ? $scope : $scope->unknown();
    }

    /**
     * Add keys to the loops whose contents use them.
     *
     * @param  array<int, int>  $marks
     */
    private function addKeys(Outline $outline, array $marks): void
    {
        foreach ($marks as $mark) {
            $statement = $this->statements[$mark] ?? null;
            $block = $outline->block($mark);

            if ($statement instanceof Loop && $block !== null) {
                $contents = Arr::where(
                    $this->statements,
                    fn (Statement $statement, int $other): bool => $other > $mark && $other < Arr::last($block),
                );

                $this->statements[$mark] = $statement->keyedFor(array_values($contents));
            }
        }
    }

    /**
     * Translate an expression, when it is supported.
     */
    private function read(int $mark, Scope $scope): ?Statement
    {
        return $this->syntax->translate($this->script->expressions[$mark]->source, $scope);
    }

    /**
     * Remember what became of an expression.
     */
    private function add(int $mark, Statement $statement): void
    {
        $this->statements[$mark] = $statement;
        $this->variables = [...$this->variables, ...$statement->variables()];
    }

    /**
     * Roles of expressions, by mark.
     *
     * @param  array<int, int>  $marks
     * @return array<int, Role>
     */
    private function roles(array $marks): array
    {
        return Arr::mapWithKeys($marks, fn (int $mark): array => [
            $mark => $this->syntax->role($this->script->expressions[$mark]->source),
        ]);
    }
}
