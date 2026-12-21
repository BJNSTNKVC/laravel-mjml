<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Concerns;

use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\All;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Attributes;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Carousel;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Image;
use Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components\Raw;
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
            'mj-all' => All::class,
            'mj-attributes' => Attributes::class,
            'mj-carousel' => Carousel::class,
            'mj-image' => Image::class,
            'mj-raw' => Raw::class,
        ]);
        View::addNamespace('mjml', __DIR__.'/../Fixtures/Examples/Email/resources/views');
    }
}
