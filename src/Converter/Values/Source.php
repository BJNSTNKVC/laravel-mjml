<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Converter\Values;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class Source
{
    /**
     * Pattern of the end of an MJML file's name.
     */
    public const string EXTENSION = '~\.mjml$~iD';

    /**
     * Create a new source instance.
     *
     * @param  string  $path  Full path of the file.
     * @param  string  $folder  Full path of the folder being converted.
     */
    private function __construct(
        public string $path,
        private string $folder,
    ) {
        //
    }

    /**
     * Create the source of a file in a folder.
     */
    public static function in(string $folder, string $path): self
    {
        return new self(self::file($path), self::resolve($folder));
    }

    /**
     * Full path of a folder.
     */
    public static function resolve(string $folder): string
    {
        return Str::replace(DIRECTORY_SEPARATOR, '/', (string) realpath($folder));
    }

    /**
     * File that this one includes.
     */
    public function included(Inclusion $inclusion): ?self
    {
        $file = $inclusion->in(dirname($this->path));

        return is_file($file) ? new self(self::file($file), $this->folder) : null;
    }

    /**
     * Name of the view the file becomes, with its folders.
     */
    public function name(): string
    {
        // Laravel reads each dot in the name of a view as a folder, so it could not
        // find an email with one in the name of its file. We will put hyphens in
        // their place, which keeps the name as close as possible to its own.
        return self::without($this->path, $this->folder)
            ->map(fn (string $part): string => Str::replaceMatches(self::EXTENSION, '', $part) ?? $part)
            ->map(fn (string $part): string => Str::replace('.', '-', $part))
            ->implode('/');
    }

    /**
     * Folder of the view the file becomes, in another one.
     */
    public function folderIn(string $folder): string
    {
        $name = $this->name();

        return Str::contains($name, '/') ? "{$folder}/".Str::beforeLast($name, '/') : $folder;
    }

    /**
     * Path of the file as an include in a folder writes it.
     */
    public function pathFrom(string $folder): string
    {
        $ups = self::without($folder, $this->path)->map(fn (): string => '..');

        return self::without($this->path, $folder)
            ->map(fn (string $part): string => rawurlencode($part))
            ->prepend($ups->implode('/'))
            ->filter(fn (string $part): bool => $part !== '')
            ->implode('/');
    }

    /**
     * Path of the file as shown to the user.
     */
    public function label(): string
    {
        $current = self::resolve((string) getcwd());

        return Str::replaceStart("{$current}/", '', $this->path);
    }

    /**
     * Full path of a file, under the name it has there.
     */
    private static function file(string $path): string
    {
        return self::resolve(dirname($path)).'/'.basename($path);
    }

    /**
     * Parts of a path, without those it shares with another.
     *
     * @return Collection<int, string>
     */
    private static function without(string $path, string $other): Collection
    {
        $others = Str::of($other)->explode('/');

        return Str::of($path)
            ->explode('/')
            ->skipUntil(fn (string $part, int $index): bool => $part !== $others->get($index))
            ->values();
    }
}
