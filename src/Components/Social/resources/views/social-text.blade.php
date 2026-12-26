@php($tag = $link() === null ? 'span' : 'a')

@if($slot->isNotEmpty())
    <td
        style="{{ $styles([
            'vertical-align' => 'middle',
            'padding' => $textPadding,
            'text-align' => $align,
        ]) }}"
    >
        <{{ $tag }}
            @if($tag === 'a')
                href="{{ $link() }}"
                @isset($rel) rel="{{ $rel }}" @endisset
                target="{{ $target }}"
            @endif
            style="{{ $styles([
                'color' => $color,
                'font-size' => $fontSize,
                'font-weight' => $fontWeight,
                'font-style' => $fontStyle,
                'font-family' => $fontFamily,
                'line-height' => $lineHeight,
                'text-decoration' => $textDecoration,
            ]) }}"
        >
            {{ $slot }}
        </{{ $tag }}>
    </td>
@endif
