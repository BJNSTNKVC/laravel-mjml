<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\View\Components;

use Bjnstnkvc\Mjml\Components\Breakpoint\View\Components\Breakpoint;
use Bjnstnkvc\Mjml\Components\Font\View\Components\Font;
use Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components\HtmlAttributes;
use Bjnstnkvc\Mjml\Components\Preview\View\Components\Preview;
use Bjnstnkvc\Mjml\Components\Raw\View\Components\Raw;
use Bjnstnkvc\Mjml\Components\Style\View\Components\Style;
use Bjnstnkvc\Mjml\Components\Title\View\Components\Title;
use Bjnstnkvc\Mjml\Css\Document;
use Bjnstnkvc\Mjml\Css\Inliner;
use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Helpers\Outlook;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Override;

class Mjml extends Component
{
    /**
     * Breakpoint of an email that doesn't set one.
     */
    private const string BREAKPOINT = '480px';

    /**
     * Addresses of the fonts MJML loads when used, by name.
     */
    private const array FONTS = [
        'Open Sans' => 'https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,700',
        'Droid Sans' => 'https://fonts.googleapis.com/css?family=Droid+Sans:300,400,500,700',
        'Lato' => 'https://fonts.googleapis.com/css?family=Lato:300,400,500,700',
        'Roboto' => 'https://fonts.googleapis.com/css?family=Roboto:300,400,500,700',
        'Ubuntu' => 'https://fonts.googleapis.com/css?family=Ubuntu:300,400,500,700',
    ];

    /**
     * Create a new component instance.
     *
     * @param  string|null  $owa  Version older Outlook.com inboxes show.
     * @param  string  $lang  Language the email is written in.
     * @param  string  $dir  Direction the email is read in.
     */
    public function __construct(
        public readonly ?string $owa = null,
        public string $lang = 'und',
        public string $dir = 'auto',
    ) {
        $this->lang = $lang ?: 'und';
        $this->dir = $dir ?: 'auto';
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        $html = $this->body()?->toHtml() ?? '';
        $body = $this->addAttributes(Outlook::minify($html));
        $breakpoint = $this->breakpoint();

        return $this->view('mjml::mjml', [
            'start' => $this->start(),
            'head' => $this->child('mj-head'),
            'body' => new HtmlString($body),
            'fonts' => $this->fonts($body),
            'breakpoint' => $breakpoint,
            'queries' => $this->queries(),
            'componentStyles' => $this->headStyles($breakpoint),
            'tagStyles' => $this->tagStyles(),
        ]);
    }

    /**
     * Render the email as small as it can be.
     */
    #[Override]
    public function toHtml(): string
    {
        $html = Inliner::inline(parent::toHtml(), $this->inlineCss());
        $merged = Outlook::merge($html);

        return Html::minify($merged);
    }

    /**
     * Last title in the head.
     */
    public function title(): string
    {
        return $this->last(Title::class)?->text() ?? '';
    }

    /**
     * Last preview in the head.
     */
    public function preview(): ?HtmlString
    {
        return $this->last(Preview::class)?->hidden();
    }

    /**
     * Part of the email that readers see.
     */
    private function body(): ?BodyComponent
    {
        $body = $this->child('mj-body');

        return $body instanceof BodyComponent ? $body : null;
    }

    /**
     * Last component of a class directly inside the head.
     *
     * @template TComponent of Component
     *
     * @param  class-string<TComponent>  $class
     * @return TComponent|null
     */
    private function last(string $class): ?Component
    {
        return Collection::make($this->child('mj-head')?->children)
            ->whereInstanceOf($class)
            ->last();
    }

    /**
     * Contents that go before the document, each on a line.
     */
    private function start(): HtmlString
    {
        $lines = Collection::make($this->children)
            ->whereInstanceOf(Raw::class)
            ->filter(fn (Raw $raw): bool => $raw->isFileStart())
            ->map(fn (Raw $raw): string => $raw->toHtml())
            ->filter(fn (string $html): bool => $html !== '')
            ->map(fn (string $html): string => "{$html}\n")
            ->implode('');

        return new HtmlString($lines);
    }

    /**
     * Add the HTML attributes from the head to the body.
     */
    private function addAttributes(string $body): string
    {
        $selectors = $this->selectors();

        if ($selectors === []) {
            return $body;
        }

        $document = new Document($body);

        foreach ($selectors as $path => $attributes) {
            foreach ($attributes as $name => $value) {
                $document->set((string) $path, (string) $name, $value);
            }
        }

        return $document->toHtml();
    }

    /**
     * HTML attributes set in the head, by selector.
     *
     * @return array<array-key, array<array-key, string>>
     */
    private function selectors(): array
    {
        $components = Collection::make($this->child('mj-head')?->children)
            ->whereInstanceOf(HtmlAttributes::class)
            ->flatMap(fn (HtmlAttributes $attributes): array => $attributes->selectors())
            ->all();

        $selectors = [];

        foreach ($components as $selector) {
            $path = (string) $selector->path;

            $selectors[$path] = array_replace($selectors[$path] ?? [], $selector->values());
        }

        return $selectors;
    }

    /**
     * Addresses of the fonts the body uses.
     *
     * @return array<int, string>
     */
    private function fonts(string $body): array
    {
        $families = self::families($body, $this->inlineCss());

        $added = Collection::make($this->child('mj-head')?->children)
            ->whereInstanceOf(Font::class)
            ->mapWithKeys(fn (Font $font): array => [(string) $font->name => $font->url()]);

        return Collection::make(self::FONTS)
            ->replace($added)
            ->filter(fn (string $url, string $name): bool => $url !== '' && Str::contains($families, $name, ignoreCase: true))
            ->values()
            ->all();
    }

    /**
     * Fonts named in the inline styles of the body.
     */
    private static function families(string $body, string $css): string
    {
        preg_match_all('~"[^"]*?font-family:([^"]*)(?=")~i', $body, $written);
        preg_match_all('~font-family\s*:([^;}]*)~i', $css, $added);

        $families = implode("\n", [...$written[1], ...$added[1]]);

        return Attributes::decode($families);
    }

    /**
     * Screen width from which columns sit side by side.
     */
    private function breakpoint(): string
    {
        $width = $this->last(Breakpoint::class)?->screen();

        return $width ?? self::BREAKPOINT;
    }

    /**
     * Classes of the media queries in the body, by rule.
     *
     * @return array<string, list<string>>
     */
    private function queries(): array
    {
        $queries = [];

        foreach ($this->body()?->mediaQueries() ?? [] as $class => $rule) {
            $queries[$rule][] = $class;
        }

        return $queries;
    }

    /**
     * Styles the components in the body add to the head.
     *
     * @return array<int, HtmlString>
     */
    private function headStyles(string $breakpoint): array
    {
        $own = [];
        $shared = [];

        foreach (self::within($this->body()) as $component) {
            $own[] = $component->componentHeadStyle($breakpoint);
            $shared[$component->componentName] ??= $component->headStyle($breakpoint);
        }

        return Collection::make([...$own, ...$shared])
            ->filter(fn (?string $style): bool => $style !== null)
            ->map(fn (string $style): HtmlString => new HtmlString($style))
            ->values()
            ->all();
    }

    /**
     * CSS of the email for the head, by component.
     *
     * @return array<int, HtmlString>
     */
    private function tagStyles(): array
    {
        return Collection::make($this->child('mj-head')?->children)
            ->whereInstanceOf(Style::class)
            ->reject(fn (Style $style): bool => $style->isInline())
            ->map(fn (Style $style): string => $style->css())
            ->filter(fn (string $css): bool => $css !== '')
            ->map(fn (string $css): HtmlString => new HtmlString($css))
            ->values()
            ->all();
    }

    /**
     * CSS that goes on the elements it matches.
     */
    private function inlineCss(): string
    {
        return Collection::make($this->child('mj-head')?->children)
            ->whereInstanceOf(Style::class)
            ->filter(fn (Style $style): bool => $style->isInline())
            ->map(fn (Style $style): string => $style->css())
            ->implode("\n");
    }

    /**
     * A body component and every one inside it, outermost first.
     *
     * @return list<BodyComponent>
     */
    private static function within(?Component $component): array
    {
        if (! $component instanceof BodyComponent) {
            return [];
        }

        $components = [$component];

        foreach ($component->children as $child) {
            $components = [...$components, ...self::within($child)];
        }

        return $components;
    }

    /**
     * Whether the email starts with this component.
     */
    #[Override]
    protected function isRoot(): bool
    {
        return true;
    }
}
