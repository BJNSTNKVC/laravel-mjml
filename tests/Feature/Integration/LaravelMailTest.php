<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Integration;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Fixtures\Mail\LogoMail;
use Bjnstnkvc\Mjml\Tests\Fixtures\Mail\QueuedWelcomeNotification;
use Bjnstnkvc\Mjml\Tests\Fixtures\Mail\WelcomeMail;
use Bjnstnkvc\Mjml\Tests\Fixtures\Mail\WelcomeNotification;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Orchestra\Testbench\Attributes\WithConfig;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;

#[WithConfig('mail.default', 'array')]
#[WithConfig('queue.default', 'sync')]
class LaravelMailTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Folder of the fixtures.
     */
    private const string FIXTURES = __DIR__.'/../../Fixtures/Mail';

    /**
     * Image the emails embed, as base64 PNG data.
     */
    private const string LOGO = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR4nGNgAAIAAAUAAXpeqz8AAAAASUVORK5CYII=';

    /**
     * Names of the queued jobs that ran.
     *
     * @var list<string>
     */
    private array $jobs = [];

    /**
     * Find the views of the emails and record the queued jobs.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(self::FIXTURES.'/views');

        Event::listen(JobProcessed::class, function (JobProcessed $event): void {
            /** @var array{data: array{commandName: string}} $payload */
            $payload = $event->job->payload();

            $this->jobs[] = $payload['data']['commandName'];
        });
    }

    /**
     * Routes that show the emails in a browser.
     *
     * @param  Router  $router
     */
    #[Override]
    protected function defineRoutes($router): void
    {
        $router->get('/mailable', fn (): WelcomeMail => new WelcomeMail('John Doe'));
        $router->get('/notification', fn (): MailMessage => (new WelcomeNotification('John Doe'))->toMail(new AnonymousNotifiable));
        $router->get('/logo', fn (): LogoMail => new LogoMail(base64_decode(self::LOGO)));
    }

    #[Test]
    public function it_sends_a_mailable_built_from_the_components(): void
    {
        Mail::to('john@example.com')->send(new WelcomeMail('John Doe'));

        $this->assertSameMarkup($this->official(), (string) $this->sent()->getHtmlBody());
    }

    #[Test]
    public function it_sends_a_queued_mailable(): void
    {
        Mail::to('john@example.com')->queue(new WelcomeMail('John Doe'));

        $this->assertSame([SendQueuedMailable::class], $this->jobs);
        $this->assertSameMarkup($this->official(), (string) $this->sent()->getHtmlBody());
    }

    #[Test]
    public function it_sends_a_notification_built_from_the_components(): void
    {
        Notification::route('mail', 'john@example.com')->notify(new WelcomeNotification('John Doe'));

        $this->assertSameMarkup($this->official(), (string) $this->sent()->getHtmlBody());
    }

    #[Test]
    public function it_sends_a_queued_notification(): void
    {
        Notification::route('mail', 'john@example.com')->notify(new QueuedWelcomeNotification('John Doe'));

        $this->assertSame([SendQueuedNotifications::class], $this->jobs);
        $this->assertSameMarkup($this->official(), (string) $this->sent()->getHtmlBody());
    }

    #[Test]
    #[DataProvider('previews')]
    public function it_shows_the_email_in_a_browser(string $uri): void
    {
        $this->assertSameMarkup($this->official(), (string) $this->get($uri)->assertOk()->getContent());
    }

    #[Test]
    public function it_sends_embedded_images_along_with_the_email(): void
    {
        Mail::to('john@example.com')->send(new LogoMail(base64_decode(self::LOGO)));

        $email = $this->sent();
        $image = $email->getAttachments()[0];

        $this->assertSame(self::LOGO, base64_encode($image->getBody()));
        $this->assertStringContainsString("src=\"cid:{$image->getContentId()}\"", (string) $email->getHtmlBody());
    }

    #[Test]
    public function it_shows_embedded_images_in_a_browser(): void
    {
        $html = (string) $this->get('/logo')->assertOk()->getContent();

        $image = Str::match('~<img [^>]*src="data:image/png;base64,([^"]+)"~', $html);

        $this->assertSame(self::LOGO, Str::replaceMatches('~\s~', '', $image));
    }

    #[Test]
    public function it_lets_tests_look_into_the_email(): void
    {
        (new WelcomeMail('John Doe'))
            ->assertSeeInHtml('Hello John Doe,')
            ->assertSeeInOrderInHtml(['Hello John Doe,', 'Lorem ipsum dolor sit amet.']);
    }

    /**
     * Addresses of the emails shown in a browser.
     *
     * @return array<string, array{string}>
     */
    public static function previews(): array
    {
        return [
            'a mailable' => ['/mailable'],
            'a notification' => ['/notification'],
        ];
    }

    /**
     * MJML's output for the welcome email.
     */
    private function official(): string
    {
        return (string) file_get_contents(self::FIXTURES.'/welcome.html');
    }

    /**
     * The only email that was sent.
     */
    private function sent(): Email
    {
        $transport = Mail::getSymfonyTransport();

        $this->assertInstanceOf(ArrayTransport::class, $transport);

        $sent = $transport->messages()->sole();

        $this->assertInstanceOf(SentMessage::class, $sent);

        $email = $sent->getOriginalMessage();

        $this->assertInstanceOf(Email::class, $email);

        return $email;
    }
}
