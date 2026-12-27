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
     * @param  string  $file  File the component is in.
     * @param  int  $line  Line in that file.
     * @param  bool  $isCompiled  Whether the file is a compiled view.
     */
    public function __construct(
        private readonly string $file,
        private readonly int $line,
        private readonly bool $isCompiled = true,
    ) {
        //
    }

    /**
     * Place in a file that is not a view.
     */
    public static function inFile(string $file, int $line): self
    {
        return new self($file, $line, isCompiled: false);
    }

    /**
     * Path of a file, as shown to developers.
     */
    public static function name(string $path): string
    {
        return Str::after($path, App::basePath().DIRECTORY_SEPARATOR);
    }

    /**
     * Path of the view, before it was compiled.
     */
    public function view(): ?string
    {
        return $this->isCompiled ? $this->path(self::read($this->file)) : $this->file;
    }

    /**
     * Line and path of a tag.
     */
    public function toString(string $tag): string
    {
        if (! $this->isCompiled) {
            return $this->file === '' ? '' : "Line {$this->line} of ".self::name($this->file);
        }

        $compiled = self::read($this->file);
        $path = $this->path($compiled);

        if ($path === null) {
            return '';
        }

        $name = self::name($path);
        $line = $this->sourceLine($tag, $compiled, self::read($path));

        return $line === null ? $name : "Line {$line} of {$name}";
    }

    /**
     * Path Blade notes at the end of a compiled view.
     */
    private function path(string $compiled): ?string
    {
        $path = Str::match('~/\*\*PATH (.+) ENDPATH\*\*/ \?>\s*$~D', $compiled);

        if ($path === '') {
            return null;
        }

        // Blade saves markup it renders from a string next to the compiled views and
        // removes it again later on. A path in there means nothing to a developer,
        // so we will treat the component as one that is not in a file at all.
        return dirname($path) === dirname($this->file) ? null : $path;
    }

    /**
     * Line of the tag in the view as it was written.
     */
    private function sourceLine(string $tag, string $compiled, string $source): ?int
    {
        $name = "->withName('{$tag}')";
        $before = Str::of($compiled)->explode("\n")->take($this->line)->implode("\n");
        $blade = $this->withoutUncompiled(Tags::prefix($source));

        // Compiled views have more lines than the ones they are made from, although
        // their tags stay in the same order. We will count how many of this tag
        // come first, and then look up the tag with that number in the view.
        preg_match_all("~<\s*x[-:]{$tag}(?=[\s/>])~", $blade, $tags, PREG_OFFSET_CAPTURE);

        $offset = $tags[0][Str::substrCount($before, $name) - 1][1] ?? null;

        if ($offset === null || count($tags[0]) !== Str::substrCount($compiled, $name)) {
            return null;
        }

        // The pattern gives us an offset in bytes, which the string helper of Laravel
        // could take for a number of characters. We will leave this one to PHP, so
        // accented letters further up in the view never lead to the wrong line.
        return substr_count($blade, "\n", 0, $offset) + 1;
    }

    /**
     * Blank out the parts of a view Blade doesn't compile.
     */
    private function withoutUncompiled(string $source): string
    {
        return (string) preg_replace_callback(
            '~\{\{--.*?--}}|(?<!@)@verbatim.*?@endverbatim|(?<!@)@php.*?@endphp~s',
            fn (array $match): string => (string) Str::replaceMatches('~[^\n]~', ' ', $match[0]),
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
