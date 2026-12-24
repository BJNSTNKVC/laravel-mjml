<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Specificity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SpecificityTest extends TestCase
{
    /**
     * @param  array{int, int, int}  $expected
     */
    #[Test]
    #[DataProvider('selectors')]
    public function it_counts_ids_classes_and_tags(string $selector, array $expected): void
    {
        $this->assertSame($expected, Specificity::of($selector)->toArray());
    }

    /**
     * Selectors with their number of IDs, classes and tags.
     *
     * @return array<string, array{string, array{int, int, int}}>
     */
    public static function selectors(): array
    {
        return [
            'any element' => ['*', [0, 0, 0]],
            'tag' => ['p', [0, 0, 1]],
            'class' => ['.intro', [0, 1, 0]],
            'ID' => ['#intro', [1, 0, 0]],
            'everything' => ['table#one > td.two.three b', [1, 2, 3]],
            'names with dashes and digits' => ['#one-1 .two_2-b h1', [1, 1, 1]],
            'escaped characters' => ['.w-1\/2 .a\.b', [0, 2, 0]],
            'letters outside of ASCII' => ['.größe é', [0, 1, 1]],
            'attribute' => ['a[href]', [0, 1, 1]],
            'attribute with a value like a selector' => ['a[href="#one.two three"]', [0, 1, 1]],
            'pseudo-class' => ['tr:first-child', [0, 0, 2]],
            'pseudo-class with an argument' => ['tr:nth-child(2n + 1) td', [0, 0, 3]],
            'negation' => ['td:not(.price)', [0, 1, 1]],
            'negation of a pseudo-class' => ['td:not(:nth-child(2))', [0, 0, 2]],
            'negation of a negation' => ['td:not(:not(.price))', [0, 1, 1]],
            'element inside' => ['td:has(.price)', [0, 0, 2]],
            'element inside without another' => ['td:has(> b:not(.price)) p', [0, 0, 3]],
        ];
    }
}
