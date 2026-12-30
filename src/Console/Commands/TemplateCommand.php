<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Commands;

use Bjnstnkvc\Mjml\Console\Concerns\WritesEmails;
use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Console\Values\Template;
use Bjnstnkvc\Mjml\Exceptions\TemplateNotFound;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class TemplateCommand extends Command
{
    use WritesEmails;

    /**
     * Pattern of the names an email can have.
     */
    private const string NAME = '~^[\w-]+([./][\w-]+)*$~D';

    /**
     * Name, arguments and options of the command.
     *
     * @var string
     */
    protected $signature = 'mjml:template
        {template? : Template to copy, leave it out to see all of them}
        {name? : Name for the email, the one of the template by default}
        {--output= : Folder for the Blade email, resources/views/mail by default}
        {--force : Overwrite the email and its images if they already exist}';

    /**
     * Description of the command.
     *
     * @var string
     */
    protected $description = 'List the ready-made emails, or copy one into the app';

    /**
     * Execute the console command.
     */
    public function handle(Filesystem $files, TemplateFinder $finder): int
    {
        $name = $this->argument('template');

        if (blank($name)) {
            $this->list($finder->all());

            return self::SUCCESS;
        }

        try {
            $template = $finder->find($name);
        } catch (TemplateNotFound $exception) {
            $this->components->error($exception->getMessage());
            $this->list($finder->all());

            return self::FAILURE;
        }

        return $this->copy($files, $template);
    }

    /**
     * Show the templates and how to copy one.
     *
     * @param  array<string, Template>  $templates
     */
    private function list(array $templates): void
    {
        foreach ($templates as $name => $template) {
            $this->components->twoColumnDetail($name, $template->description());
        }

        $this->components->info('Copy one into the app with php artisan mjml:template {template} {name}.');
    }

    /**
     * Copy a template and its images into the app.
     */
    private function copy(Filesystem $files, Template $template): int
    {
        $name = $this->argument('name') ?? $template->name();

        if (! Str::isMatch(self::NAME, $name)) {
            $this->components->error("An email can't be named {$name}. Use letters, numbers, hyphens and underscores, with dots or slashes between folders.");

            return self::FAILURE;
        }

        $path = Str::replace('.', '/', $name);
        $target = $this->outputPath("{$path}.blade.php");

        if ($files->exists($target) && $this->option('force') !== true) {
            $this->components->error("{$target} already exists. Use another name, or --force to overwrite it.");

            return self::FAILURE;
        }

        $files->ensureDirectoryExists(dirname($target));
        $files->put($target, $template->email($path));

        $this->components->info("Copied the {$template->name()} template to {$target}.");

        if ($template->images() !== []) {
            $folder = App::publicPath(Template::PUBLIC_FOLDER."/{$path}");

            $this->copyImages($files, $template, $folder);
            $this->components->info("Its images are in {$folder}. Replace them with your own.");
        }

        return self::SUCCESS;
    }

    /**
     * Copy the images of a template to a folder.
     */
    private function copyImages(Filesystem $files, Template $template, string $folder): void
    {
        $files->ensureDirectoryExists($folder);

        foreach ($template->images() as $image) {
            $target = "{$folder}/".basename($image);

            if ($files->missing($target) || $this->option('force') === true) {
                $files->copy($image, $target);
            }
        }
    }
}
