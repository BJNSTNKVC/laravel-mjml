<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Commands;

use Bjnstnkvc\Mjml\Console\Enums\Outcome;
use Bjnstnkvc\Mjml\Converter\Converter;
use Bjnstnkvc\Mjml\Converter\Values\Conversion;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Values\Source;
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
     *
     * @throws FileNotFoundException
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

        $folder = $this->folder();

        $files->ensureDirectoryExists($folder);

        $conversions = Converter::convert($files, $sources, $folder);
        $outcomes = Arr::map($conversions, fn (Conversion $conversion): Outcome => $this->save($files, $conversion));

        if (in_array(Outcome::Skipped, $outcomes, true)) {
            $this->components->warn('Emails that already exist were left as they are. Use --force to overwrite them.');
        }

        return in_array(Outcome::Failed, $outcomes, true) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * MJML files at a path.
     *
     * @return list<Source>
     */
    private function sources(string $path): array
    {
        if (is_file($path)) {
            return Str::isMatch(Source::EXTENSION, $path) ? [Source::in(dirname($path), $path)] : [];
        }

        if (! is_dir($path)) {
            return [];
        }

        $files = Finder::create()
            ->files()
            ->in($path)
            ->exclude('node_modules')
            ->name(Source::EXTENSION)
            ->sortByName();

        $sources = [];

        foreach ($files as $file) {
            $sources[] = Source::in($path, $file->getPathname());
        }

        return $sources;
    }

    /**
     * Write the email a file became and tell how it went.
     */
    private function save(Filesystem $files, Conversion $conversion): Outcome
    {
        $label = $conversion->source->label();
        $target = "{$this->folder()}/{$conversion->source->name()}.blade.php";

        if ($conversion->blade === null && ! $conversion->failure instanceof InvalidMjml) {
            $this->describe($label, '<fg=gray>LOADED BY EMAILS</>', self::details($conversion));

            return Outcome::Kept;
        }

        if (in_array($target, $this->written, true)) {
            $this->describe($label, '<fg=red>FAILED</>', ["Another file was already converted to {$target}."]);

            return Outcome::Failed;
        }

        if ($files->exists($target) && $this->option('force') !== true) {
            $this->describe($label, '<fg=yellow>ALREADY EXISTS</>');

            return Outcome::Skipped;
        }

        if ($conversion->blade === null) {
            $this->describe($label, '<fg=red>FAILED</>', self::details($conversion));

            return Outcome::Failed;
        }

        $files->ensureDirectoryExists(dirname($target));
        $files->put($target, $conversion->blade);

        $this->written[] = $target;

        $this->describe($label, $target, self::details($conversion));

        return Outcome::Converted;
    }

    /**
     * Folder the emails are written to.
     */
    private function folder(): string
    {
        $output = $this->option('output');

        return is_string($output) && filled($output) ? Str::rtrim($output, '/\\') : App::viewPath('mail');
    }

    /**
     * What there is to know about a file.
     *
     * @return list<string>
     */
    private static function details(Conversion $conversion): array
    {
        $details = Collection::make([$conversion->failure?->getMessage()])
            ->merge(Arr::map($conversion->problems, fn (Problem $problem): string => $problem->toString()))
            ->merge(Arr::map($conversion->expressions, fn (Expression $expression): string => self::warning($expression)))
            ->filter(fn (?string $detail): bool => $detail !== null);

        return array_values($details->all());
    }

    /**
     * Tell that an expression stays as it is.
     */
    private static function warning(Expression $expression): string
    {
        return "Line {$expression->line} has {$expression->text}, which emails show as it is. "
            .'Turn this file into a Blade partial to fill it in.';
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
