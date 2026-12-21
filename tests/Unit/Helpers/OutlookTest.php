<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Outlook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OutlookTest extends TestCase
{
    #[Test]
    #[DataProvider('minified')]
    public function it_removes_the_spaces_between_tags_in_conditions(string $html, string $expected): void
    {
        $this->assertSame($expected, Outlook::minify($html));
    }

    #[Test]
    #[DataProvider('merged')]
    public function it_joins_conditions_that_follow_each_other(string $html, string $expected): void
    {
        $this->assertSame($expected, Outlook::merge($html));
    }

    /**
     * Markup and how MJML minifies it.
     *
     * @return array<string, array{string, string}>
     */
    public static function minified(): array
    {
        return [
            'spaces between tags' => ["<!--[if mso | IE]>\n    <table>\n        <tr>\n<![endif]-->", '<!--[if mso | IE]><table><tr><![endif]-->'],
            'spaces at the start and end' => ['<!--[if mso | IE]> <td> <![endif]-->', '<!--[if mso | IE]><td><![endif]-->'],
            'line breaks between attributes' => ["<!--[if mso | IE]><td\n        align=\"left\"\n        width=\"300\"\n    ><![endif]-->", '<!--[if mso | IE]><td align="left" width="300" ><![endif]-->'],
            'single spaces in tags' => ['<!--[if mso | IE]><td align="left" ><![endif]-->', '<!--[if mso | IE]><td align="left" ><![endif]-->'],
            'spaces in text' => ['<!--[if mso | IE]><p>Hello   John Doe</p><![endif]-->', '<!--[if mso | IE]><p>Hello John Doe</p><![endif]-->'],
            'non-breaking spaces' => ["<!--[if mso | IE]><td>\u{a0}</td><![endif]-->", '<!--[if mso | IE]><td></td><![endif]-->'],
            'other conditions' => ["<!--[if lte mso 11]>\n    <style></style>\n<![endif]-->", '<!--[if lte mso 11]><style></style><![endif]-->'],
            'markup for other clients' => ["<!--[if !mso]><!-->\n    <div></div>\n<!--<![endif]-->", '<!--[if !mso]><!--><div></div><!--<![endif]-->'],
            'markup outside conditions' => ["<div>\n    <p>Hello   John Doe</p>\n</div>", "<div>\n    <p>Hello   John Doe</p>\n</div>"],
            'several conditions' => ['<!--[if mso]> <td> <![endif]--> <p> </p> <!--[if mso]> </td> <![endif]-->', '<!--[if mso]><td><![endif]--> <p> </p> <!--[if mso]></td><![endif]-->'],
            'invalid characters' => ["<!--[if mso | IE]> <td>\xff <![endif]-->", "<!--[if mso | IE]> <td>\xff <![endif]-->"],
        ];
    }

    /**
     * Markup and how MJML merges it.
     *
     * @return array<string, array{string, string}>
     */
    public static function merged(): array
    {
        return [
            'neighbours' => ['<!--[if mso | IE]></td><![endif]--><!--[if mso | IE]><td><![endif]-->', '<!--[if mso | IE]></td><td><![endif]-->'],
            'spaces between them' => ["<!--[if mso | IE]></td><![endif]-->\n    <!--[if mso | IE]><td><![endif]-->", '<!--[if mso | IE]></td><td><![endif]-->'],
            'three in a row' => ['<!--[if mso | IE]><tr><![endif]--><!--[if mso | IE]><td><![endif]--><!--[if mso | IE]><p><![endif]-->', '<!--[if mso | IE]><tr><td><p><![endif]-->'],
            'markup between them' => ['<!--[if mso | IE]></td><![endif]--><div></div><!--[if mso | IE]><td><![endif]-->', '<!--[if mso | IE]></td><![endif]--><div></div><!--[if mso | IE]><td><![endif]-->'],
            'other conditions' => ['<!--[if mso]></td><![endif]--><!--[if mso]><td><![endif]-->', '<!--[if mso]></td><![endif]--><!--[if mso]><td><![endif]-->'],
            'invalid characters' => ["<!--[if mso | IE]>\xff<![endif]--><!--[if mso | IE]><td><![endif]-->", "<!--[if mso | IE]>\xff<![endif]--><!--[if mso | IE]><td><![endif]-->"],
        ];
    }
}
