<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Include\View\Components;

use Bjnstnkvc\Mjml\Converter\Values\Inclusion;
use Bjnstnkvc\Mjml\Validation\Problem;
use Bjnstnkvc\Mjml\View\Builder;
use Bjnstnkvc\Mjml\View\Filler;
use Bjnstnkvc\Mjml\View\HeadComponent;
use Bjnstnkvc\Mjml\View\Loader;
use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\HtmlString;
use Override;

class MjInclude extends HeadComponent
{
    /**
     * Markup the file adds to the head.
     */
    private string $head = '';

    /**
     * Styles the file adds to the end of the head.
     */
    private string $styles = '';

    /**
     * Mistakes in the file and those it includes.
     *
     * @var list<Problem>
     */
    private array $problems = [];

    /**
     * Create a new component instance.
     *
     * @param  string|null  $path  Path of the file, from the folder of the view.
     * @param  string|null  $type  What the file holds, MJML by default.
     * @param  string|null  $cssInline  Whether its CSS goes on the elements it matches.
     * @param  array<array-key, mixed>|null  $data  Values of the variables in the file, by name.
     */
    public function __construct(
        public readonly ?string $path = null,
        public readonly ?string $type = null,
        public readonly ?string $cssInline = null,
        public readonly ?array $data = null,
    ) {
        //
    }

    /**
     * Load the file and leave its contents in this place.
     */
    #[Override]
    public function resolveView(): Closure
    {
        $hold = parent::resolveView();

        return function (array $data) use ($hold): Htmlable {
            $body = $this->load();

            /** @var Htmlable $placeholder */
            $placeholder = $hold($data);

            return new HtmlString($body.$placeholder->toHtml());
        };
    }

    /**
     * Markup the file adds to the head.
     */
    public function head(): string
    {
        return $this->head;
    }

    /**
     * Styles the file adds to the end of the head.
     */
    public function styles(): string
    {
        return $this->styles;
    }

    /**
     * Mistakes in the file and those it includes.
     *
     * @return list<Problem>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Load the file and return what belongs in this place.
     */
    private function load(): string
    {
        $written = $this->written();

        $inclusion = Inclusion::of([
            'path' => self::text($written['path'] ?? null),
            'type' => self::text($written['type'] ?? null),
            'css-inline' => self::text($written['cssInline'] ?? null),
        ]);

        $view = $this->location()?->view();
        $folder = $view === null ? App::basePath() : dirname($view);

        $data = $written['data'] ?? null;
        $filler = new Filler(is_array($data) ? $data : []);

        $loader = new Loader($filler);
        $builder = new Builder;
        $parts = $loader->load($inclusion, $folder);

        $this->head = $builder->build($parts->head);
        $this->styles = $builder->build($parts->styles);
        $this->problems = $loader->problems();

        return $builder->build($parts->body);
    }

    /**
     * Value of an attribute, if it is text.
     */
    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
