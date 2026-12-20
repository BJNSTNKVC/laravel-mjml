<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Mjml extends Component
{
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
        return view('mjml::mjml', [
            'head' => $this->child('mj-head'),
            'body' => $this->child('mj-body'),
        ]);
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
