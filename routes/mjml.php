<?php

declare(strict_types=1);

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon as AccordionIcon;
use Bjnstnkvc\Mjml\Components\Accordion\Http\IconController as AccordionIconController;
use Bjnstnkvc\Mjml\Components\Carousel\Enums\Icon as CarouselIcon;
use Bjnstnkvc\Mjml\Components\Carousel\Http\IconController as CarouselIconController;
use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Components\Social\Http\IconController as SocialIconController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

Route::get(AccordionIcon::PUBLIC_FOLDER.'/{icon}.png', AccordionIconController::class)
    ->whereIn('icon', AccordionIcon::cases())
    ->name('mjml.accordion.icon');

Route::get(CarouselIcon::PUBLIC_FOLDER.'/{icon}.png', CarouselIconController::class)
    ->whereIn('icon', CarouselIcon::cases())
    ->name('mjml.carousel.icon');

Route::get(Network::PUBLIC_FOLDER.'/{icon}.png', SocialIconController::class)
    ->whereIn('icon', Arr::map(Network::cases(), fn (Network $network): string => $network->icon()))
    ->name('mjml.social.icon');
