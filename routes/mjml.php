<?php

declare(strict_types=1);

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Components\Social\Http\IconController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

Route::get(Network::PUBLIC_FOLDER.'/{icon}.png', IconController::class)
    ->whereIn('icon', Arr::map(Network::cases(), fn (Network $network): string => $network->icon()))
    ->name('mjml.social.icon');
