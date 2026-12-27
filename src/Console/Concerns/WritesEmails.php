<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Concerns;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

trait WritesEmails
{
    /**
     * Path in the folder the emails are written to.
     */
    private function outputPath(string $path = ''): string
    {
        $output = $this->option('output');
        $folder = is_string($output) && filled($output) ? Str::rtrim($output, '/\\') : App::viewPath('mail');

        return $path === '' ? $folder : "{$folder}/{$path}";
    }
}
