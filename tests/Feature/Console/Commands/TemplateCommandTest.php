<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Console\Commands;

use Bjnstnkvc\Mjml\Console\TemplateFinder;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\SplFileInfo;

class TemplateCommandTest extends TestCase
{
    /**
     * Folder with the views and the public files.
     */
    private string $folder;

    /**
     * Use the example templates, and write to a folder of its own.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/mjml-'.bin2hex(random_bytes(8));

        File::makeDirectory($this->folder);
        Config::set('view.paths', ["{$this->folder}/views"]);
        View::addLocation("{$this->folder}/views");

        $this->app?->usePublicPath("{$this->folder}/public");
        App::instance(TemplateFinder::class, new TemplateFinder(dirname(__DIR__, 3).'/Fixtures/Templates'));
    }

    /**
     * Remove the folder.
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[Test]
    public function it_lists_the_templates(): void
    {
        [$status, $output] = $this->template();

        $this->assertSame(0, $status);
        $this->assertMatchesRegularExpression('~note \.+ A short text and nothing else~', $output);
        $this->assertMatchesRegularExpression('~order-update \.+ A logo above the state of an order~', $output);
        $this->assertStringContainsString('php artisan mjml:template {template} {name}', $output);
        $this->assertSame([], $this->files());
    }

    #[Test]
    public function it_copies_a_template_under_a_name(): void
    {
        [$status, $output] = $this->template(['template' => 'note', 'name' => 'welcome']);

        /** @var view-string $view */
        $view = 'mail.welcome';

        $this->assertSame(0, $status);
        $this->assertSame(['views/mail/welcome.blade.php'], $this->files());
        $this->assertStringContainsString("Copied the note template to {$this->folder}/views/mail/welcome.blade.php.", $output);
        $this->assertStringNotContainsString('images', $output);
        $this->assertStringContainsString('Hello John</div>', View::make($view)->render());
    }

    #[Test]
    public function it_copies_a_template_under_its_own_name(): void
    {
        $this->template(['template' => 'note']);

        $this->assertSame(['views/mail/note.blade.php'], $this->files());
    }

    #[Test]
    #[DataProvider('folders')]
    public function it_copies_a_template_to_a_folder(string $name): void
    {
        $this->template(['template' => 'note', 'name' => $name]);

        $this->assertSame(['views/mail/orders/shipped.blade.php'], $this->files());
        $this->assertTrue(View::exists('mail.orders.shipped'));
    }

    #[Test]
    public function it_copies_the_images_of_a_template(): void
    {
        [, $output] = $this->template(['template' => 'order-update', 'name' => 'orders.shipped']);

        /** @var view-string $view */
        $view = 'mail.orders.shipped';

        $this->assertSame(['public/images/mail/orders/shipped/logo.png', 'views/mail/orders/shipped.blade.php'], $this->files());
        $this->assertStringContainsString("Its images are in {$this->folder}/public/images/mail/orders/shipped.", $output);
        $this->assertStringContainsString('src="http://localhost/images/mail/orders/shipped/logo.png"', View::make($view)->render());
    }

    #[Test]
    public function it_writes_to_another_folder(): void
    {
        $this->template(['template' => 'note', '--output' => "{$this->folder}/views/emails/"]);

        $this->assertSame(['views/emails/note.blade.php'], $this->files());
    }

    #[Test]
    public function it_only_overwrites_an_email_and_its_images_when_forced(): void
    {
        $view = "{$this->folder}/views/mail/shipped.blade.php";
        $image = "{$this->folder}/public/images/mail/shipped/logo.png";

        $this->template(['template' => 'order-update', 'name' => 'shipped']);

        File::put($view, 'Edited');
        File::put($image, 'Edited');

        [$status, $output] = $this->template(['template' => 'order-update', 'name' => 'shipped']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("{$view} already exists.", $output);
        $this->assertSame('Edited', File::get($view));
        $this->assertSame('Edited', File::get($image));

        [$status] = $this->template(['template' => 'order-update', 'name' => 'shipped', '--force' => true]);

        $this->assertSame(0, $status);
        $this->assertNotSame('Edited', File::get($view));
        $this->assertNotSame('Edited', File::get($image));
    }

    #[Test]
    public function it_keeps_an_image_that_was_there_before_the_email(): void
    {
        $image = "{$this->folder}/public/images/mail/shipped/logo.png";

        File::ensureDirectoryExists(dirname($image));
        File::put($image, 'Edited');

        [$status] = $this->template(['template' => 'order-update', 'name' => 'shipped']);

        $this->assertSame(0, $status);
        $this->assertSame('Edited', File::get($image));
    }

    #[Test]
    public function it_lists_the_templates_when_there_is_none_with_that_name(): void
    {
        [$status, $output] = $this->template(['template' => 'missing']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('There is no template named missing.', $output);
        $this->assertStringContainsString('order-update', $output);
        $this->assertSame([], $this->files());
    }

    #[Test]
    #[DataProvider('names')]
    public function it_copies_nothing_under_a_name_that_does_not_work(string $name): void
    {
        [$status, $output] = $this->template(['template' => 'note', 'name' => $name]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("An email can't be named {$name}.", $output);
        $this->assertSame([], $this->files());
    }

    /**
     * Names with a folder in them.
     *
     * @return array<string, array{string}>
     */
    public static function folders(): array
    {
        return [
            'dots' => ['orders.shipped'],
            'slashes' => ['orders/shipped'],
        ];
    }

    /**
     * Names no email can have.
     *
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return [
            'empty' => [''],
            'space' => ['order shipped'],
            'quote' => ["john's"],
            'folder above' => ['../shipped'],
            'full path' => ['/shipped'],
            'empty folder' => ['orders//shipped'],
            'trailing dot' => ['shipped.'],
        ];
    }

    /**
     * Run the command and return its status and output.
     *
     * @param  array<string, mixed>  $parameters
     * @return array{int, string}
     */
    private function template(array $parameters = []): array
    {
        $status = Artisan::call('mjml:template', $parameters);

        return [$status, Artisan::output()];
    }

    /**
     * Paths of all files within the folder.
     *
     * @return list<string>
     */
    private function files(): array
    {
        $files = File::allFiles($this->folder);

        return array_values(Arr::sort(Arr::map($files, fn (SplFileInfo $file): string => $file->getRelativePathname())));
    }
}
