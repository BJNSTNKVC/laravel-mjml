<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter;

use Bjnstnkvc\Mjml\Converter\Checker;
use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Bjnstnkvc\Mjml\Validation\Problem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\View\DynamicComponent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CheckerTest extends TestCase
{
    /**
     * Folder of the fixtures.
     */
    private const string FIXTURES = __DIR__.'/../../Fixtures/Validation';

    #[Test]
    public function it_reports_what_mjml_reports(): void
    {
        $official = file(self::FIXTURES.'/email.invalid.txt', FILE_IGNORE_NEW_LINES);

        $this->assertIsArray($official);
        $this->assertEqualsCanonicalizing($official, $this->problems(File::get(self::FIXTURES.'/email.invalid.mjml')));
    }

    /**
     * @param  list<string>  $problems
     */
    #[Test]
    #[DataProvider('emails')]
    public function it_reports_the_mistakes_in_an_email(string $email, array $problems): void
    {
        $this->assertSame($problems, $this->problems($email));
    }

    #[Test]
    public function it_names_each_component_the_app_lacks_once(): void
    {
        $document = Parser::parse('<mjml><mj-body><mj-chart><mj-bar /><mj-bar /></mj-chart><mj-raw><mj-pie /></mj-raw></mj-body></mjml>');

        $this->assertSame(['mj-chart', 'mj-bar'], Checker::email($document)->missing());
    }

    #[Test]
    public function it_finds_the_components_of_the_app(): void
    {
        Blade::component('mj-chart', DynamicComponent::class);
        Blade::anonymousComponentPath(self::FIXTURES.'/views/components');

        $document = Parser::parse('<mjml><mj-body><mj-chart type="bar" /><mj-notice /></mj-body></mjml>');

        $this->assertSame([], Checker::email($document)->missing());
    }

    #[Test]
    public function it_only_finds_registered_classes_for_files_that_emails_load(): void
    {
        Blade::component('mj-chart', DynamicComponent::class);
        Blade::anonymousComponentPath(self::FIXTURES.'/views/components');

        $checker = Checker::included(Parser::parse('<mj-chart /><mj-notice />'), 'mj-body');

        $this->assertSame(['mj-notice'], $checker->missing());
        $this->assertSame(
            'Line 1 (mj-notice) — mj-notice is not part of MJML and the app has registered no class for it, so emails leave it out',
            $checker->problems()[0]->toString(),
        );
    }

    /**
     * Emails and the mistakes in them.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function emails(): array
    {
        return [
            'nothing wrong' => ['<mjml><mj-body><mj-section mj-class="wide" css-class="a" padding="0"></mj-section></mj-body></mjml>', []],
            'no body' => ['<mjml><mj-head></mj-head></mjml>', ['Line 1 (mjml) — mj-body is missing']],
            'body in another file' => ['<mjml><mj-include path="body.mjml" /></mjml>', []],
            'component MJML lacks' => [
                "<mjml><mj-body>\n<mj-chart type=\"bar\" /></mj-body></mjml>",
                ['Line 2 (mj-chart) — mj-chart is not part of MJML, and the app has no Blade component with that name'],
            ],
            'several unknown attributes' => [
                '<mjml><mj-body colour="red" size="1"></mj-body></mjml>',
                ['Line 1 (mj-body) — Attributes colour, size are illegal'],
            ],
            'attribute the parser reports' => ['<mjml><mj-body :colour="red"></mj-body></mjml>', []],
            'attributes for every component' => [
                '<mjml><mj-head><mj-attributes><mj-all size="1" /><mj-class name="a" size="1" /></mj-attributes></mj-head><mj-body></mj-body></mjml>',
                [],
            ],
            'nested HTML tags' => [
                '<mjml><mj-body><div><p></p></div></mj-body></mjml>',
                ["Line 1 (div) — Element div doesn't exist or is not registered"],
            ],
            'tag of a Blade component' => [
                "<mjml><mj-body>\n<x-alert /></mj-body></mjml>",
                ['Line 2 (x-alert) — x-alert is not part of MJML, so it is left out'],
            ],
            'tags of Blade components in an HTML tag' => [
                '<mjml><mj-body><div><x-box><x:icon /></x-box></div></mj-body></mjml>',
                [
                    "Line 1 (div) — Element div doesn't exist or is not registered",
                    'Line 1 (x-box) — x-box is not part of MJML, so it is left out',
                    'Line 1 (x:icon) — x:icon is not part of MJML, so it is left out',
                ],
            ],
            'HTML and components in a text' => [
                '<mjml><mj-body><mj-raw><p><mj-text colour="red"></mj-text></p></mj-raw></mj-body></mjml>',
                [],
            ],
        ];
    }

    /**
     * Mistakes in an email.
     *
     * @return list<string>
     */
    private function problems(string $mjml): array
    {
        $problems = Checker::email(Parser::parse($mjml))->problems();

        return array_values(Arr::map($problems, fn (Problem $problem): string => $problem->toString()));
    }
}
