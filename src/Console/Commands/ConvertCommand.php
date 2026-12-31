<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Commands;

use Bjnstnkvc\Mjml\Console\Concerns\WritesEmails;
use Bjnstnkvc\Mjml\Console\Enums\Outcome;
use Bjnstnkvc\Mjml\Console\SyntaxFinder;
use Bjnstnkvc\Mjml\Converter\Converter;
use Bjnstnkvc\Mjml\Converter\Translation\Contracts\Syntax;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Variables;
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
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

class ConvertCommand extends Command
{
    use WritesEmails;

    /**
     * Name, arguments and options of the command.
     *
     * @var string
     */
    protected $signature = 'mjml:convert
        {path* : MJML files to convert, or folders of them}
        {--output= : Folder for the Blade emails, resources/views/mail by default}
        {--syntax= : Template language the files are written in, such as handlebars, jinja, nunjucks or twig}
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
     * Whether an email written so far has unsupported parts.
     */
    private bool $hasUnsupported = false;

    /**
     * Tags in those emails that the app has no component for.
     *
     * @var list<string>
     */
    private array $missing = [];

    /**
     * Number of files with something to look at.
     */
    private int $flagged = 0;

    /**
     * Execute the console command.
     *
     * @throws FileNotFoundException
     */
    public function handle(Filesystem $files): int
    {
        /** @var string|null $name */
        $name = $this->option('syntax');
        $syntax = SyntaxFinder::find($name ?? '');

        if ($name !== null && ! $syntax instanceof Syntax) {
            $names = Collection::make(SyntaxFinder::names())->join(', ', ' and ');

            $this->components->error("There is no syntax named \"{$name}\". Those there are: {$names}.");

            return self::FAILURE;
        }

        /** @var list<string> $paths */
        $paths = $this->argument('path');

        $sources = [];
        $outcomes = [];
        $this->written = [];
        $this->hasUnsupported = false;
        $this->missing = [];
        $this->flagged = 0;

        foreach ($paths as $path) {
            $found = $this->sources($path);

            if ($found === []) {
                $this->components->error("There are no MJML files at {$path}.");

                return self::FAILURE;
            }

            $sources = [...$sources, ...$found];
        }

        $folder = $this->outputPath();

        $files->ensureDirectoryExists($folder);

        foreach (Converter::convert($files, $sources, $folder, $syntax ?? new Variables) as $conversion) {
            $outcome = $this->save($files, $conversion);
            $outcomes[] = $outcome;

            if ($outcome === Outcome::Failed || ($outcome !== Outcome::Skipped && $conversion->needsAttention())) {
                $this->flagged++;
            }
        }

        if (in_array(Outcome::Skipped, $outcomes, true)) {
            $this->components->warn('Emails that already exist were left as they are. Use --force to overwrite them.');
        }

        if ($this->hasUnsupported) {
            $this->components->warn(self::unsupported($syntax));
        }

        if ($this->missing !== []) {
            $tags = Collection::make($this->missing)->unique()->join(', ', ' and ');

            $this->components->warn("The app has no Blade component yet for {$tags}. Emails with such a tag can't render until you add one or remove the tag.");
        }

        $this->summarize();

        return in_array(Outcome::Failed, $outcomes, true) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Tell what emails show as text.
     */
    private static function unsupported(?Syntax $syntax): string
    {
        if ($syntax instanceof Syntax) {
            return "Not everything in {$syntax->name()} is supported, such as helpers or filters of your own, so emails show what is listed as text.";
        }

        $names = Collection::make(SyntaxFinder::names())
            ->map(fn (string $name): string => "--syntax={$name}")
            ->join(', ', ' or ');

        return 'Only variables are converted. Loops, conditions, filters and names Laravel uses itself are not supported yet, so emails show those as text. '
            ."Add {$names} when the files are written in that language, to convert more of them.";
    }

    /**
     * Tell how many emails were written and what to look at.
     */
    private function summarize(): void
    {
        $count = count($this->written);
        $written = "Converted {$count} ".Str::plural('email', $count);

        if ($this->flagged > 0) {
            $files = "{$this->flagged} ".Str::plural('file', $this->flagged);

            $this->components->warn("{$written}. Check what is listed below {$files}.");
        } elseif ($count > 0) {
            $this->components->info("{$written}. There is nothing to fix.");
        }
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
        $target = $this->outputPath("{$conversion->source->name()}.blade.php");

        if ($conversion->blade === null && ! $conversion->failure instanceof InvalidMjml) {
            $this->describe($label, '<fg=gray>INCLUDED</>', self::details($conversion));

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
        $this->hasUnsupported = $this->hasUnsupported || $conversion->expressions !== [];
        $this->missing = [...$this->missing, ...$conversion->missing];

        $this->describe($label, $target, self::details($conversion));

        return Outcome::Converted;
    }

    /**
     * What there is to know about a file.
     *
     * @return list<string>
     */
    private static function details(Conversion $conversion): array
    {
        $isEmail = $conversion->blade !== null;

        $details = Collection::make([$conversion->failure?->getMessage()])
            ->merge(Arr::map($conversion->problems, fn (Problem $problem): string => $problem->toString()))
            ->push(self::needs($conversion->variables))
            ->merge(Arr::map($conversion->expressions, fn (Expression $expression): string => self::warning($expression, $isEmail)))
            ->filter(fn (?string $detail): bool => $detail !== null);

        return array_values($details->all());
    }

    /**
     * Tell which variables a file needs.
     *
     * @param  list<string>  $variables
     */
    private static function needs(array $variables): ?string
    {
        if ($variables === []) {
            return null;
        }

        $names = Collection::make($variables)
            ->map(fn (string $variable): string => "\${$variable}")
            ->join(', ', ' and ');

        return "Needs {$names}";
    }

    /**
     * Tell that an expression stays as it is.
     */
    private static function warning(Expression $expression, bool $isEmail): string
    {
        if ($isEmail) {
            return "Line {$expression->line} has {$expression->text}, which is not supported";
        }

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
