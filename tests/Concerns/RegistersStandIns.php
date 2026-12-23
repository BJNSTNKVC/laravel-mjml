<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Carousel;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Image;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

trait RegistersStandIns
{
    /**
     * Stand in for the components the package doesn't have yet.
     */
    protected function setUpRegistersStandIns(): void
    {
        Blade::components([
            'mj-carousel' => Carousel::class,
            'mj-image' => Image::class,
        ]);
        View::addNamespace('mjml', __DIR__.'/../Fixtures/Examples/Email/resources/views');
    }
}
