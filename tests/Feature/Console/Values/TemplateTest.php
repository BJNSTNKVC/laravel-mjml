<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Console\Values;

use Bjnstnkvc\Mjml\Console\Values\Template;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;

class TemplateTest extends TestCase
{
    /**
     * Folder with the example templates.
     */
    private const string FOLDER = __DIR__.'/../../../Fixtures/Templates';

    #[Test]
    public function it_has_the_name_of_its_view(): void
    {
        $this->assertSame('note', $this->note()->name());
        $this->assertSame('order-update', $this->orderUpdate()->name());
    }

    #[Test]
    public function it_is_described_by_the_comment_it_starts_with(): void
    {
        $this->assertSame('A short text and nothing else.', $this->note()->description());
        $this->assertSame('A logo above the state of an order.', $this->orderUpdate()->description());
    }

    #[Test]
    public function it_gives_the_email_without_its_description(): void
    {
        $email = $this->orderUpdate()->email('order-update');

        $this->assertStringStartsWith('<mjml>', $email);
        $this->assertStringContainsString('{{-- Logo --}}', $email);
        $this->assertStringContainsString("asset('images/mail/order-update/logo.png')", $email);
    }

    #[Test]
    public function it_points_the_email_to_its_own_images(): void
    {
        $email = $this->orderUpdate()->email('orders/shipped');

        $this->assertStringContainsString("asset('images/mail/orders/shipped/logo.png')", $email);
        $this->assertStringNotContainsString('order-update', $email);
    }

    #[Test]
    public function it_uses_the_tags_of_blade_when_those_of_mjml_are_turned_off(): void
    {
        Config::set('mjml.tags', false);

        $email = $this->note()->email('note');

        $this->assertStringStartsWith('<x-mjml>', $email);
        $this->assertStringContainsString('<x-mj-text>Hello John</x-mj-text>', $email);
        $this->assertStringNotContainsString('<mj-', $email);
    }

    #[Test]
    public function it_knows_its_images(): void
    {
        $this->assertSame([], $this->note()->images());
        $this->assertSame([self::FOLDER.'/OrderUpdate/resources/images/logo.png'], $this->orderUpdate()->images());
    }

    /**
     * Template without images.
     */
    private function note(): Template
    {
        return new Template(self::FOLDER.'/Note/resources/views/note.blade.php');
    }

    /**
     * Template with an image.
     */
    private function orderUpdate(): Template
    {
        return new Template(self::FOLDER.'/OrderUpdate/resources/views/order-update.blade.php');
    }
}
