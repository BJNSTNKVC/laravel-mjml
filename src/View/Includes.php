<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Components\Include\View\Components\MjInclude;
use Bjnstnkvc\Mjml\Converter\Nodes\Element;
use Bjnstnkvc\Mjml\Converter\Nodes\Rendered;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Arr;

class Includes
{
    /**
     * Markup the includes add to the head.
     */
    private string $added = '';

    /**
     * Styles the includes add to the end of the head.
     */
    private string $styles = '';

    /**
     * Mistakes in the included files.
     *
     * @var list<Problem>
     */
    private array $problems = [];

    /**
     * Create a new includes instance.
     *
     * @param  Component|null  $head  First head of the email.
     */
    private function __construct(
        private readonly Placeholders $placeholders,
        private readonly ?Component $head,
    ) {
        //
    }

    /**
     * Move what includes add to the head of an email there.
     *
     * @return list<Problem>
     */
    public static function settle(Component $email, Placeholders $placeholders): array
    {
        $head = Arr::first($email->contents('mj-head'));
        $includes = new self($placeholders, $head);

        $includes->collect($email);

        $rest = $includes->takeAdded().$includes->styles;

        if ($rest === '') {
            return $includes->problems;
        }

        if ($head instanceof Component) {
            $head->rewrite(fn (string $html): string => $html.$rest);
        } else {
            $created = (new Builder)->build([new Element('mj-head', [], [new Rendered($rest)], null, 1)]);

            $email->rewrite(fn (string $html): string => $created.$html);
        }

        return $includes->problems;
    }

    /**
     * Take the includes out of a component and those inside it.
     */
    private function collect(Component $component): void
    {
        $isHead = $component === $this->head;
        $before = $isHead ? $this->takeAdded() : '';

        $component->rewrite(fn (string $html): string => $before.$this->placeholders->replace(
            $html,
            function (Component $child, string $placeholder) use ($isHead): string {
                if ($child instanceof MjInclude) {
                    $this->take($child);

                    $placeholder = '';
                } else {
                    $this->collect($child);
                }

                return $isHead ? $placeholder.$this->takeAdded() : $placeholder;
            },
        ));
    }

    /**
     * Take what an include adds to the head.
     */
    private function take(MjInclude $include): void
    {
        $this->added .= $include->head();
        $this->styles .= $include->styles();
        $this->problems = [...$this->problems, ...$include->problems()];
    }

    /**
     * Take the markup added to the head so far.
     */
    private function takeAdded(): string
    {
        $added = $this->added;

        $this->added = '';

        return $added;
    }
}
