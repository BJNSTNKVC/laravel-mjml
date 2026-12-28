<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\FoodDelivery\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FoodDeliveryTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'food-delivery';
    }

    /**
     * @param  array{int, int}  $bowl
     * @param  array{int, int}  $coupons
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_shows_each_picture_next_to_its_text_or_below_it(int $width, array $bowl, array $coupons): void
    {
        $this->browse(function (Browser $browser) use ($width, $bowl, $coupons): void {
            $this->viewport($browser, $width)->visit('/');

            foreach (['Bowl of noodles' => $bowl, 'Coupons' => $coupons] as $name => $picture) {
                $image = "img[alt=\"{$name}\"]";
                $text = ".mj-column-per-55:has(+ .mj-column-per-45 {$image})";

                $this->assertSame([[0, 0], $picture], $this->places($browser, "{$text}, {$image}"));
            }
        });
    }

    /**
     * @param  array{int, int, int}  $columns
     */
    #[Test]
    #[DataProvider('products')]
    public function it_keeps_each_product_on_one_row(int $width, array $columns): void
    {
        [$quantity, $name, $price] = $columns;

        $this->browse(function (Browser $browser) use ($width, $quantity, $name, $price): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([
                [$quantity, 0], [$name, 0], [$price, 0],
                [$quantity, 40], [$name, 40], [$price, 40],
                [$quantity, 80], [$name, 80], [$price, 80],
            ], $this->places($browser, <<<'CSS'
                .mj-column-per-20:has(+ .mj-column-per-55), .mj-column-per-20 + .mj-column-per-55, .mj-column-per-55 + .mj-column-per-25
                CSS));
        });
    }

    #[Test]
    #[DataProvider('totals')]
    public function it_keeps_the_total_next_to_its_label(int $width, int $label, int $total): void
    {
        $this->browse(function (Browser $browser) use ($width, $label, $total): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([[$label, 0], [$total, 0]], $this->places($browser, '.mj-column-per-70, .mj-column-per-30'));
        });
    }

    #[Test]
    #[DataProvider('addresses')]
    public function it_keeps_both_addresses_next_to_their_labels(int $width, int $label, int $address): void
    {
        $this->browse(function (Browser $browser) use ($width, $label, $address): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([
                [$label, 0], [$address, 0],
                [$label, 40], [$address, 40],
            ], $this->places($browser, <<<'CSS'
                .mj-column-per-20:not(:has(img)):has(+ .mj-column-per-80), .mj-column-per-20:not(:has(img)) + .mj-column-per-80
                CSS));
        });
    }

    /**
     * Screens, with the places of the bowl and the coupons.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [330, 50], [330, 37]],
            'phone' => [360, [45, 250], [45, 202]],
        ];
    }

    /**
     * Screens, with the left edges of the quantity, name and price.
     *
     * @return array<string, array{int, array{int, int, int}}>
     */
    public static function products(): array
    {
        return [
            'as wide as the email' => [600, [30, 138, 435]],
            'phone' => [360, [30, 90, 255]],
        ];
    }

    /**
     * Screens, with the left edges of the label and the total.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function totals(): array
    {
        return [
            'as wide as the email' => [600, 30, 408],
            'phone' => [360, 30, 240],
        ];
    }

    /**
     * Screens, with the left edges of the labels and the addresses.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function addresses(): array
    {
        return [
            'as wide as the email' => [600, 30, 138],
            'phone' => [360, 30, 90],
        ];
    }
}
