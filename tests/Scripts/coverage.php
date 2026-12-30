<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$path = $argv[1] ?? '';
$report = is_file($path) ? simplexml_load_file($path) : false;
$metrics = $report instanceof SimpleXMLElement ? $report->project->metrics : null;
$total = (int) ($metrics['statements'] ?? 0);
$covered = (int) ($metrics['coveredstatements'] ?? 0);

if (! $report instanceof SimpleXMLElement || $total === 0) {
    fwrite(STDERR, "No coverage was found in [{$path}].".PHP_EOL);

    exit(1);
}

Collection::make($report->xpath('//file[line[@type="stmt" and @count="0"]]') ?: [])
    ->each(function (SimpleXMLElement $file): void {
        $name = Str::after((string) $file['name'], getcwd().'/');
        $lines = Collection::make($file->xpath('line[@type="stmt" and @count="0"]') ?: [])
            ->map(fn (SimpleXMLElement $line): string => (string) $line['num'])
            ->implode(', ');

        echo "{$name}: {$lines}".PHP_EOL;
    });

printf('Coverage: %d of %d lines (%.2f%%)'.PHP_EOL, $covered, $total, floor($covered / $total * 10000) / 100);

exit($covered === $total ? 0 : 1);
