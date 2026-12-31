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
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Assignment;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Condition;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Loop;
use Bjnstnkvc\Mjml\Converter\Translation\Statements\Note;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Reference;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Role;
use Bjnstnkvc\Mjml\Converter\Translation\Values\Scope;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Converter\Writing\Escaper;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
     * Names that the file assigns values to, so far.
     *
     * @var list<string>
     */
    private array $assigned = [];

    /**
     * Marks in comments that readers never get.
     *
     * @var list<int>
     */
    private array $hidden = [];

    /**
     * Marks that are in what the email prints, so far.
     *
     * @var array<int, true>
     */
    private array $printed = [];

    /**
     * Names that end with each loop, by its mark.
     *
     * @var array<int, array<string, bool>>
     */
    private array $kept = [];

    /**
     * Create a new translator instance.
     *
     * @param  Scope  $scope  Scope of what is translated next.
     * @param  array<int, array<string, bool>>  $known  Names that end with each loop, from a draft.
     */
    private function __construct(
        private readonly Script $script,
        private readonly Syntax $syntax,
        private Scope $scope,
        private readonly array $known = [],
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
        $draft = new self($script, $syntax, Scope::email());

        $draft->document($document);

        $scope = Scope::email([...$draft->variables, ...$draft->scope->taken], $draft->assigned);

        return (new self($script, $syntax, $scope, $draft->kept))->document($document);
    }

    /**
     * Translate a document.
     */
    private function document(Document $document): Translation
    {
        $nodes = $this->nodes($document->nodes, isOutside: true);

        return new Translation(
            document: $document->withNodes($nodes),
            script: $this->script,
            statements: $this->statements,
            variables: array_values(Arr::where(
                $this->variables,
                fn (string $name, int $index): bool => array_search($name, $this->variables, true) === $index,
            )),
            hidden: [...$this->hidden, ...$this->unprinted()],
        );
    }

    /**
     * Marks of the variables in what the email leaves out.
     *
     * @return list<int>
     */
    private function unprinted(): array
    {
        return array_keys(Arr::where(
            $this->script->expressions,
            fn (Expression $expression, int $mark): bool => $expression->variable instanceof Variable && ! Arr::exists($this->printed, $mark),
        ));
    }

    /**
     * Translate nodes next to each other.
     *
     * @param  list<Node>  $nodes
     * @param  bool  $isOutside  Whether they are in no other node.
     * @return list<Node>
     */
    private function nodes(array $nodes, bool $isOutside = false): array
    {
        $pieces = Collection::make($nodes)->flatMap(fn (Node $node): array => $this->cut($node))->all();
        $translated = [];

        $items = Arr::map($pieces, fn (Node $node): Node|int => $node instanceof Piece ? $node->mark ?? $node : $node);

        $this->walk($items, function (Node $node, int $index) use (&$translated, $isOutside): void {
            $translated[$index] = $this->node($node, $isOutside);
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

        $roles = $this->roles($this->script->marks($contents));
        $outline = new Outline($roles);
        $parts = $this->script->split($contents);

        // An assignment that stands between components has to get out of its mj-raw to
        // run right there. We will leave it where it is when there is anything else
        // around it, as that would only end up in several elements without a need.
        $isBare = $node instanceof Text || Collection::make($parts)->every(fn (int|string $part): bool => is_int($part)
            ? $outline->isLoose($part) || $roles[$part]->isAssignment
            : Str::trim($part, Html::SPACES) === '');

        $isCut = fn (int|string $part): bool => is_int($part)
            && ($outline->isLoose($part) || ($isBare && $roles[$part]->isAssignment));

        if (Arr::first($parts, $isCut) === null || (! $node instanceof Text && ! $node instanceof Element)) {
            return [$node];
        }

        $pieces = Arr::map($parts, fn (int|string $part): Piece => new Piece(
            origin: $node,
            contents: is_int($part) ? Script::mark($part) : $part,
            mark: is_int($part) && $isCut($part) ? $part : null,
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
    private function node(Node $node, bool $isOutside): Node
    {
        match (true) {
            $isOutside && ($node instanceof Piece || $node instanceof Text) => $this->notes($node),
            $node instanceof Piece => $this->text($node->contents),
            $node instanceof Text => $this->text($node->text),
            $node instanceof Comment => $this->comment($node->text, $isOutside),
            default => null,
        };

        return $node instanceof Element ? $this->element($node) : $node;
    }

    /**
     * Translate an element and everything inside it.
     */
    private function element(Element $element): Element
    {
        if ($element->tag === 'mj-include') {
            return $element->withData($this->data(array_keys($element->data)));
        }

        $attributes = Arr::where($element->attributes, fn (string $value, int|string $name): bool => Writer::accepts((string) $name));

        foreach ($attributes as $value) {
            $this->text($value, isInline: $element->isComponent());
        }

        $this->text($element->html ?? '');

        return $element->withChildren($this->nodes($element->children));
    }

    /**
     * Translate a comment, unless it stays in the view.
     */
    private function comment(string $text, bool $isOutside): void
    {
        if ($isOutside || Escaper::findsComponents($this->script->restore($text))) {
            $this->hidden = [...$this->hidden, ...$this->script->marks($text)];
        } else {
            $this->text($text);
        }
    }

    /**
     * Translate only the notes in a text.
     */
    private function notes(Piece|Text $node): void
    {
        $contents = $node instanceof Piece ? $node->contents : $node->text;

        foreach ($this->script->marks($contents) as $mark) {
            $statement = $this->read($mark);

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
    private function data(array $names): array
    {
        $data = [];

        foreach ($names as $name) {
            // Blade has a variable with this name inside of a loop, so the names in a
            // template language never refer to it. Files without a language do get
            // here with it, and those mean just any variable of the whole email.
            $value = $name === 'loop' ? Reference::variable($name) : $this->scope->find($name);

            if ($value instanceof Reference) {
                $data[$name] = $value->php();
                $this->variables = [...$this->variables, ...$value->variables];
            }
        }

        return $data;
    }

    /**
     * Translate the expressions in a text.
     *
     * @param  bool  $isInline  Whether Blade runs no directives in it.
     */
    private function text(string $text, bool $isInline = false): void
    {
        $this->walk($this->script->marks($text), isInline: $isInline);
    }

    /**
     * Translate expressions, each in its own scope.
     *
     * @param  array<int, Node|int>  $items  Marks of the expressions, and nodes between them.
     * @param  (callable(Node, int): void)|null  $visit  Translates such a node.
     * @param  bool  $isInline  Whether Blade runs no directives in there.
     */
    private function walk(array $items, ?callable $visit = null, bool $isInline = false): void
    {
        $marks = array_filter($items, is_int(...));
        $outline = new Outline($this->roles($marks));
        $before = null;

        /** @var array<int, array{int, Branches, int}> $blocks */
        $blocks = [];

        foreach ($items as $index => $item) {
            if ($item instanceof Node) {
                if ($visit !== null) {
                    $visit($item, $index);
                }

                continue;
            }

            $block = $outline->block($item);

            if ($block !== null) {
                $branches = new Branches($this->scope, $this->block($block, $isInline));
                $blocks += array_fill_keys(array_slice($block, 1), [$item, $branches, count($this->variables)]);

                $this->scope = $branches->first();
            } elseif (Arr::exists($blocks, $item)) {
                $this->leave($item, $outline, ...$blocks[$item]);
            } elseif ($outline->isUnfinished($item)) {
                $before ??= $this->scope;

                $this->scope = $this->unfinished($item);
            } elseif (! $outline->isLoose($item)) {
                $this->alone($item, $isInline);
            }
        }

        $this->scope = $before ?? $this->scope;

        $this->addKeys($outline, $marks);
    }

    /**
     * Leave a part of a block for what comes next.
     *
     * @param  int  $first  Mark that starts the block.
     * @param  int  $count  Number of variables found before its contents.
     */
    private function leave(int $mark, Outline $outline, int $first, Branches $branches, int $count): void
    {
        if (! $outline->isEnd($mark)) {
            $this->scope = $branches->next($this->scope);

            return;
        }

        $this->scope = $branches->finish($this->scope);

        $read = array_slice($this->variables, $count);

        $this->kept[$first] = Arr::mapWithKeys($branches->own(), fn (string $name): array => [$name => in_array($name, $read, true)]);

        $condition = $branches->condition();

        if ($condition instanceof Condition) {
            $this->add($first, $condition);
        }
    }

    /**
     * Translate an expression that belongs to no block.
     */
    private function alone(int $mark, bool $isInline): void
    {
        $statement = $this->read($mark);

        $this->printed[$mark] = true;

        if ($statement instanceof Assignment && ! $isInline) {
            $this->add($mark, $statement);

            $this->assigned[] = $statement->name;
            $this->scope = $statement->scope;
        } elseif ($statement instanceof Statement && ! $statement->isDirective()) {
            $this->add($mark, $statement);
        }
    }

    /**
     * Translate the expressions a block consists of.
     *
     * @param  non-empty-list<int>  $marks
     * @return list<Statement>
     */
    private function block(array $marks, bool $isInline): array
    {
        $block = $this->read($marks[0]);

        if ($block instanceof Loop) {
            $block = $block->keep($this->known[$marks[0]] ?? []);
        }

        if (! $block instanceof Block || ($isInline && ! $block instanceof Condition)) {
            return [];
        }

        $others = Arr::map(array_slice($marks, 1, -1), fn (int $mark): ?Statement => $this->read($mark));
        $statements = $block->complete(array_values($others)) ?? [];

        foreach ($statements as $index => $statement) {
            $this->add($marks[$index], $statement);
        }

        return $statements;
    }

    /**
     * Scope of what comes after a block that never ends.
     */
    private function unfinished(int $mark): Scope
    {
        $statement = $this->read($mark);

        return $statement instanceof Condition && $statement->scope === $this->scope ? $this->scope : $this->scope->unknown();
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

                $this->statements[$mark] = $statement->keyed(array_values($contents));
            }
        }
    }

    /**
     * Translate an expression, when it is supported.
     */
    private function read(int $mark): ?Statement
    {
        return $this->syntax->translate($this->script->expressions[$mark]->source, $this->scope);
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
