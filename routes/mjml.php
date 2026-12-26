<?php

declare(strict_types=1);

use Bjnstnkvc\Mjml\Components\Accordion\Enums\Icon;
use Bjnstnkvc\Mjml\Components\Accordion\Http\IconController as AccordionIconController;
use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Components\Social\Http\IconController as SocialIconController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

Route::get(Icon::PUBLIC_FOLDER.'/{icon}.png', AccordionIconController::class)
    ->whereIn('icon', Icon::cases())
    ->name('mjml.accordion.icon');

Route::get(Network::PUBLIC_FOLDER.'/{icon}.png', SocialIconController::class)
    ->whereIn('icon', Arr::map(Network::cases(), fn (Network $network): string => $network->icon()))
    ->name('mjml.social.icon');
