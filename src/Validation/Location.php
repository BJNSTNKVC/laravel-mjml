<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Bjnstnkvc\Mjml\Helpers\Tags;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class Location
{
    /**
     * Create a new location instance.
     *
     * @param  string  $file  Compiled view the component is in.
     * @param  int  $line  Line in the compiled view.
     */
    public function __construct(
        private readonly string $file,
        private readonly int $line,
    ) {
        //
    }

    /**
     * Line and path of a tag.
     */
    public function toString(string $tag): string
    {
        $compiled = self::read($this->file);
        $path = $this->path($compiled);

        if ($path === null) {
            return '';
        }

        $name = Str::after($path, App::basePath().DIRECTORY_SEPARATOR);
        $line = $this->sourceLine($tag, $compiled, self::read($path));

        return $line === null ? $name : "Line {$line} of {$name}";
    }

    /**
     * Path Blade notes at the end of a compiled view.
     */
    private function path(string $compiled): ?string
    {
        if (preg_match('~/\*\*PATH (.+) ENDPATH\*\*/ \?>\s*$~D', $compiled, $match) !== 1) {
            return null;
        }

        // Blade saves markup it renders from a string next to the compiled views and
        // removes it again later on. A path in there means nothing to a developer,
        // so we will treat the component as one that is not in a file at all.
        return dirname($match[1]) === dirname($this->file) ? null : $match[1];
    }

    /**
     * Line of the tag in the view as it was written.
     */
    private function sourceLine(string $tag, string $compiled, string $source): ?int
    {
        $name = "->withName('{$tag}')";
        $lines = explode("\n", $compiled);
        $before = implode("\n", array_slice($lines, 0, $this->line));
        $blade = $this->withoutUncompiled(Tags::prefix($source));

        // Compiled views have more lines than the ones they are made from, although
        // their tags stay in the same order. We will count how many of this tag
        // come first, and then look up the tag with that number in the view.
        preg_match_all("~<\s*x[-:]{$tag}(?=[\s/>])~", $blade, $tags, PREG_OFFSET_CAPTURE);

        $offset = $tags[0][substr_count($before, $name) - 1][1] ?? null;

        if ($offset === null || count($tags[0]) !== substr_count($compiled, $name)) {
            return null;
        }

        return substr_count($blade, "\n", 0, $offset) + 1;
    }

    /**
     * Blank out the parts of a view Blade doesn't compile.
     */
    private function withoutUncompiled(string $source): string
    {
        return (string) preg_replace_callback(
            '~\{\{--.*?--}}|(?<!@)@verbatim.*?@endverbatim|(?<!@)@php.*?@endphp~s',
            fn (array $match): string => (string) preg_replace('~[^\n]~', ' ', $match[0]),
            $source,
        );
    }

    /**
     * Contents of a file.
     */
    private static function read(string $file): string
    {
        return is_file($file) ? (string) file_get_contents($file) : '';
    }
}
