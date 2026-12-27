<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Carousel\View\Components\CarouselImage;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionMethod;
use ReflectionParameter;

class CarouselImageTest extends TestCase
{
    #[Test]
    public function it_has_the_defaults_of_mjml(): void
    {
        $this->assertSame(
            [
                'alt' => '',
                'target' => '_blank',
            ],
            Arr::where($this->attributes(CarouselImage::resolve([])), fn (mixed $value): bool => is_string($value)),
        );
    }

    #[Test]
    #[DataProvider('values')]
    public function it_accepts_an_attribute(string $attribute, string $value, string $expected): void
    {
        $this->assertSame($expected, $this->attributes(CarouselImage::resolve([$attribute => $value]))[$attribute]);
    }

    #[Test]
    public function it_shows_the_image_itself_in_the_thumbnail(): void
    {
        $this->assertSame('/photo.jpg', CarouselImage::resolve(['src' => '/photo.jpg'])->thumbnail());
        $this->assertSame('/photo.jpg', CarouselImage::resolve(['src' => '/photo.jpg', 'thumbnailsSrc' => ''])->thumbnail());
        $this->assertSame('/small.jpg', CarouselImage::resolve(['src' => '/photo.jpg', 'thumbnailsSrc' => '/small.jpg'])->thumbnail());
        $this->assertNull(CarouselImage::resolve([])->thumbnail());
    }

    #[Test]
    #[TestWith(['80px', 80])]
    #[TestWith(['80.5px', 80])]
    #[TestWith(['25%', 25])]
    #[TestWith(['wide', null])]
    #[TestWith([null, null])]
    public function it_reads_the_width_of_the_thumbnail(?string $width, ?int $expected): void
    {
        $this->assertSame($expected, CarouselImage::resolve(['tbWidth' => $width])->thumbnailWidth());
    }

    #[Test]
    #[TestWith(['photo', 'photo-thumbnail'])]
    #[TestWith(['photo first', 'photo-thumbnail first-thumbnail'])]
    #[TestWith(['', ''])]
    #[TestWith([null, ''])]
    public function it_gives_the_thumbnail_classes_of_its_own(?string $class, string $expected): void
    {
        $this->assertSame($expected, CarouselImage::resolve(['cssClass' => $class])->thumbnailClass());
    }

    /**
     * Attributes with a value, and the one used.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function values(): array
    {
        return [
            'text' => ['alt', 'Freddie', 'Freddie'],
            'text with entities' => ['alt', 'John &amp; Jane Doe', 'John & Jane Doe'],
            'border radius' => ['borderRadius', '50%', '50%'],
            'CSS classes' => ['cssClass', 'photo first', 'photo first'],
            'link' => ['href', 'https://example.com?a=1&amp;b=2', 'https://example.com?a=1&b=2'],
            'relationship' => ['rel', 'noopener', 'noopener'],
            'address' => ['src', 'https://example.com/photo.jpg?a=1&amp;b=2', 'https://example.com/photo.jpg?a=1&b=2'],
            'target' => ['target', '_self', '_self'],
            'thumbnail border' => ['tbBorder', '1px solid #cccccc', '1px solid #cccccc'],
            'thumbnail border radius' => ['tbBorderRadius', '50%', '50%'],
            'thumbnail width' => ['tbWidth', '80px', '80px'],
            'thumbnail address' => ['thumbnailsSrc', 'https://example.com/small.jpg', 'https://example.com/small.jpg'],
            'title' => ['title', 'Lorem ipsum', 'Lorem ipsum'],
        ];
    }

    /**
     * Attributes of the component, by parameter.
     *
     * @return array<string, mixed>
     */
    private function attributes(CarouselImage $component): array
    {
        return Collection::make((new ReflectionMethod($component, '__construct'))->getParameters())
            ->mapWithKeys(fn (ReflectionParameter $parameter): array => [$parameter->name => $component->{$parameter->name}])
            ->all();
    }
}
