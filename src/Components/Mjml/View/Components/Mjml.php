<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\View\Components;

use Bjnstnkvc\Mjml\Helpers\Outlook;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Override;

class Mjml extends Component
{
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
        $body = new HtmlString(Outlook::minify($this->child('mj-body')?->toHtml() ?? ''));

        return view('mjml::mjml', [
            'head' => $this->child('mj-head'),
            'body' => $body,
            'fonts' => $this->fonts($body->toHtml()),
            'queries' => $this->queries(),
        ]);
    }

    /**
     * Render the email, joining the conditional comments for Outlook.
     */
    #[Override]
    public function toHtml(): string
    {
        return Outlook::merge(parent::toHtml());
    }

    /**
     * Addresses of the fonts the body uses.
     *
     * @return list<string>
     */
    private function fonts(string $body): array
    {
        return array_values(array_filter(
            self::FONTS,
            fn (string $name): bool => preg_match('~"[^"]*font-family:[^"]*'.preg_quote($name, '~').'[^"]*"~i', $body) === 1,
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * Classes of the media queries in the body, by rule.
     *
     * @return array<string, list<string>>
     */
    private function queries(): array
    {
        $queries = [];

        foreach ($this->child('mj-body')?->mediaQueries() ?? [] as $class => $rule) {
            $queries[$rule][] = $class;
        }

        return $queries;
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
