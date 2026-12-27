<a
    class="mj-carousel-thumbnail {{ $name }}-thumbnail {{ $name }}-thumbnail-{{ $number }} {{ $image->thumbnailClass() }}"
    href="#{{ $number }}"
    style="{{ $styles([
        'border' => $image->tbBorder,
        'border-radius' => $image->tbBorderRadius,
        'display' => $thumbnailDisplay,
        'overflow' => 'hidden',
        'width' => $image->tbWidth,
    ]) }}"
    target="{{ $image->target }}"
>
    <label for="{{ $name }}-radio-{{ $number }}">
        <img
            alt="{{ $image->alt }}"
            @if($image->thumbnail() !== null) src="{{ $image->thumbnail() }}" @endif
            style="display: block; width: 100%; height: auto;"
            @if($image->thumbnailWidth() !== null) width="{{ $image->thumbnailWidth() }}" @endif
        >
    </label>
</a>
