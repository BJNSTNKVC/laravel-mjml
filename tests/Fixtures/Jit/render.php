<?php

declare(strict_types=1);

use Bjnstnkvc\Mjml\MjmlServiceProvider;
use Illuminate\Foundation\Application as Laravel;
use Illuminate\Support\Facades\Blade;
use Orchestra\Testbench\Foundation\Application;

require __DIR__.'/../../../vendor/autoload.php';

Application::create(basePath: null, resolvingCallback: function (Laravel $app): void {
    $app->register(MjmlServiceProvider::class);
});

$email = <<<'BLADE'
    <x-mjml>
        <x-mj-body>
            @foreach (range(1, 3) as $section)
                <x-mj-section>
                    <x-mj-column>
                        <x-mj-text>Hello John Doe</x-mj-text>
                        <x-mj-text>Lorem ipsum</x-mj-text>
                    </x-mj-column>
                    <x-mj-column>
                        <x-mj-text>Hello Jane Doe</x-mj-text>
                        <x-mj-text>Dolor sit amet</x-mj-text>
                    </x-mj-column>
                </x-mj-section>
            @endforeach
        </x-mj-body>
    </x-mjml>
    BLADE;

for ($rendered = 0; $rendered < 300; $rendered++) {
    Blade::render($email, deleteCachedView: true);
}

echo $rendered;
