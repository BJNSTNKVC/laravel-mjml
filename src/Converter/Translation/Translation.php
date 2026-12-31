<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Document;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Statement;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Variable;
use Bjnstnkvc\Mjml\Helpers\Value;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Translation
{
    /**
     * Classes that statements can call.
     *
     * @var list<class-string>
     */
    private const array CLASSES = [Value::class, Str::class];

    /**
     * Create a new translation instance.
     *
     * @param  Document  $document  File with directives where its blocks were.
     * @param  Script  $script  Expressions of the file.
     * @param  array<int, Statement>  $statements  What became of the supported ones, by mark.
     * @param  list<string>  $variables  Names of the variables the email needs.
     * @param  list<int>  $hidden  Marks that readers never get.
     */
    public function __construct(
        public Document $document,
        public Script $script,
        public array $statements,
        public array $variables,
        private array $hidden,
    ) {
        //
    }

    /**
     * Expressions that stay as text.
     *
     * @return list<Expression>
     */
    public function unsupported(): array
    {
        return $this->others([...array_keys($this->statements), ...$this->hidden]);
    }

    /**
     * Expressions of an included file that stay as text.
     *
     * @return list<Expression>
     */
    public function unfilled(): array
    {
        return $this->others(array_keys($this->filled()));
    }

    /**
     * Names that only mean something else in an included file.
     *
     * @return list<string>
     */
    public function foreign(): array
    {
        $filled = Arr::map($this->filled(), fn (Variable $variable): string => $variable->name);

        $names = Collection::make($this->unfilled())
            ->map(fn (Expression $expression): ?string => $expression->variable?->name)
            ->whereNotNull()
            ->diff($filled);

        return array_values($names->all());
    }

    /**
     * Classes that the email calls.
     *
     * @return list<class-string>
     */
    public function classes(): array
    {
        $blade = Collection::make($this->statements)->map(fn (Statement $statement): string => $statement->toBlade())->implode("\n");
        $classes = Arr::where(self::CLASSES, fn (string $class): bool => Str::contains($blade, class_basename($class).'::'));

        return array_values($classes);
    }

    /**
     * Variables that an include fills in too, by mark.
     *
     * @return array<int, Variable>
     */
    private function filled(): array
    {
        return Collection::make($this->script->expressions)
            ->map(fn (Expression $expression): ?Variable => $expression->variable)
            ->filter(fn (?Variable $variable, int $mark): bool => $variable instanceof Variable
                && $variable->toBlade() === ($this->statements[$mark] ?? null)?->toBlade())
            ->all();
    }

    /**
     * Expressions apart from some, with those of other languages.
     *
     * @param  list<int>  $marks
     * @return list<Expression>
     */
    private function others(array $marks): array
    {
        $expressions = Arr::where(
            $this->script->expressions,
            fn (Expression $expression, int $mark): bool => ! in_array($mark, $marks, true),
        );

        $others = Collection::make(Expression::all($this->script->contents))
            ->map(fn (Expression $expression): Expression => $expression->withText($this->script->restore($expression->text)));

        $all = Collection::make($expressions)
            ->merge($others)
            ->unique('text')
            ->sortBy('line');

        return array_values($all->all());
    }
}
