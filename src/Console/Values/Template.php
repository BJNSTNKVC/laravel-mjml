<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Console\Values;

use Bjnstnkvc\Mjml\Helpers\Tags;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

readonly class Template
{
    /**
     * Folder of the images, in the public folder of the app.
     */
    public const string PUBLIC_FOLDER = 'images/mail';

    /**
     * Create a new template instance.
     *
     * @param  string  $view  Path of the view.
     */
    public function __construct(
        private string $view,
    ) {
        //
    }

    /**
     * Name of the template.
     */
    public function name(): string
    {
        return basename($this->view, '.blade.php');
    }

    /**
     * What the template is for, from the comment it starts with.
     */
    public function description(): string
    {
        return Str::of(File::get($this->view))
            ->betweenFirst('{{--', '--}}')
            ->trim()
            ->toString();
    }

    /**
     * Contents of the email the template becomes under a name.
     */
    public function email(string $name): string
    {
        $folder = self::PUBLIC_FOLDER;

        $email = Str::of(File::get($this->view))
            ->after('--}}')
            ->ltrim()
            ->replace("{$folder}/{$this->name()}/", "{$folder}/{$name}/")
            ->toString();

        return Tags::disabled() ? Tags::withPrefix($email) : $email;
    }

    /**
     * Paths of the images in the template.
     *
     * @return list<string>
     */
    public function images(): array
    {
        return glob(dirname($this->view, 2).'/images/*') ?: [];
    }
}
