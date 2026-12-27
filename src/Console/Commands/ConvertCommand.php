<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Commands;

use Bjnstnkvc\Mjml\Console\Enums\Outcome;
use Bjnstnkvc\Mjml\Converter\Parser;
use Bjnstnkvc\Mjml\Converter\Writer;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class ConvertCommand extends Command
{
    /**
     * Pattern of the end of an MJML file's name.
     */
    private const string EXTENSION = '~\.mjml$~iD';

    /**
     * Name, arguments and options of the command.
     *
     * @var string
     */
    protected $signature = 'mjml:convert
        {path* : MJML files to convert, or folders of them}
        {--output= : Folder for the Blade emails, resources/views/mail by default}
        {--force : Overwrite emails that already exist}';

    /**
     * Description of the command.
     *
     * @var string
     */
    protected $description = 'Convert MJML files to Blade emails';

    /**
     * Paths of the emails written so far.
     *
     * @var list<string>
     */
    private array $written = [];

    /**
     * Execute the console command.
     */
    public function handle(Filesystem $files): int
    {
        /** @var list<string> $paths */
        $paths = $this->argument('path');

        $sources = [];
        $this->written = [];

        foreach ($paths as $path) {
            $found = $this->sources($path);

            if ($found === []) {
                $this->components->error("There are no MJML files at {$path}.");

                return self::FAILURE;
            }

            $sources = [...$sources, ...$found];
        }

        $outcomes = Arr::map($sources, fn (string $name, string $source): Outcome => $this->convert($files, $source, $name));

        if (in_array(Outcome::Skipped, $outcomes, true)) {
            $this->components->warn('Emails that already exist were left as they are. Use --force to overwrite them.');
        }

        return in_array(Outcome::Failed, $outcomes, true) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Names of the MJML files at a path, by path.
     *
     * @return array<string, string>
     */
    private function sources(string $path): array
    {
        if (is_file($path)) {
            return Str::isMatch(self::EXTENSION, $path) ? [$path => basename($path)] : [];
        }

        if (! is_dir($path)) {
            return [];
        }

        $files = Finder::create()
            ->files()
            ->in($path)
            ->exclude('node_modules')
            ->name(self::EXTENSION)
            ->sortByName();

        $names = [];

        foreach ($files as $file) {
            $names[$file->getPathname()] = $file->getRelativePathname();
        }

        return $names;
    }

    /**
     * Convert an MJML file and tell how it went.
     *
     * @throws FileNotFoundException
     */
    private function convert(Filesystem $files, string $source, string $name): Outcome
    {
        $target = $this->target($name);

        if (in_array($target, $this->written, true)) {
            $this->describe($source, '<fg=red>FAILED</>', ["Another file was already converted to {$target}."]);

            return Outcome::Failed;
        }

        if ($files->exists($target) && $this->option('force') !== true) {
            $this->describe($source, '<fg=yellow>ALREADY EXISTS</>');

            return Outcome::Skipped;
        }

        try {
            $document = Parser::parse($files->get($source));
            $blade = Writer::write($document);
        } catch (InvalidMjml $exception) {
            $this->describe($source, '<fg=red>FAILED</>', [$exception->getMessage()]);

            return Outcome::Failed;
        }

        $files->ensureDirectoryExists(dirname($target));
        $files->put($target, $blade);

        $this->written[] = $target;

        $problems = Collection::make($document->problems)
            ->map(fn (Problem $problem): string => $problem->toString())
            ->all();

        $this->describe($source, $target, $problems);

        return Outcome::Converted;
    }

    /**
     * Path of the email an MJML file becomes.
     */
    private function target(string $name): string
    {
        $output = $this->option('output');
        $folder = is_string($output) && filled($output) ? Str::rtrim($output, '/\\') : App::viewPath('mail');

        // Laravel reads each dot in the name of a view as a folder, so it could not
        // find an email with one in the name of its file. We will put hyphens in
        // their place, which keeps the name as close as possible to its own.
        $view = Str::of($name)
            ->replaceMatches(self::EXTENSION, '')
            ->replace('.', '-')
            ->toString();

        return "{$folder}/{$view}.blade.php";
    }

    /**
     * Show what became of a file.
     *
     * @param  array<int, string>  $details
     */
    private function describe(string $source, string $result, array $details = []): void
    {
        $this->components->twoColumnDetail($source, $result);

        if ($details !== []) {
            $this->components->bulletList($details);
        }
    }
}
