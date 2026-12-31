<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

require __DIR__.'/../../vendor/autoload.php';

$fixture = $argv[1] ?? '';
$template = (string) file_get_contents($fixture);
$data = (string) file_get_contents(Str::replaceEnd('.mjml', '.json', $fixture));
$twig = new Environment(new ArrayLoader, ['strict_variables' => true]);

echo $twig->createTemplate($template)->render((array) json_decode($data, associative: true, flags: JSON_THROW_ON_ERROR));
