@php($tag = filled($href) ? 'a' : 'p')

<table
    border="0"
    cellpadding="0"
    cellspacing="0"
    role="presentation"
    style="{{ $styles([
        'border-collapse' => 'separate',
        'width' => $width,
        'line-height' => '100%',
    ]) }}"
>
    <tbody>
        <tr>
            <td
                align="center"
                @if($backgroundColor !== 'none') bgcolor="{{ $backgroundColor }}" @endif
                role="presentation"
                style="{{ $styles([
                    'border' => $border,
                    'border-bottom' => $borderBottom,
                    'border-left' => $borderLeft,
                    'border-radius' => $borderRadius,
                    'border-right' => $borderRight,
                    'border-top' => $borderTop,
                    'cursor' => 'auto',
                    'font-style' => $fontStyle,
                    'height' => $height,
                    'mso-padding-alt' => $innerPadding,
                    'text-align' => $textAlign,
                    'background' => $backgroundColor,
                ]) }}"
                valign="{{ $verticalAlign }}"
            >
                <{{ $tag }}
                    @isset($href) href="{{ $href }}" @endisset
                    @isset($name) name="{{ $name }}" @endisset
                    @isset($rel) rel="{{ $rel }}" @endisset
                    @isset($title) title="{{ $title }}" @endisset
                    style="{{ $styles([
                        'display' => 'inline-block',
                        'width' => $contentWidth(),
                        'background' => $backgroundColor,
                        'color' => $color,
                        'font-family' => $fontFamily,
                        'font-size' => $fontSize,
                        'font-style' => $fontStyle,
                        'font-weight' => $fontWeight,
                        'line-height' => $lineHeight,
                        'letter-spacing' => $letterSpacing,
                        'margin' => '0',
                        'text-decoration' => $textDecoration,
                        'text-transform' => $textTransform,
                        'padding' => $innerPadding,
                        'mso-padding-alt' => '0px',
                        'border-radius' => $borderRadius,
                    ]) }}"
                    @if($tag === 'a') target="{{ $target }}" @endif
                >
                    {{ $slot }}
                </{{ $tag }}>
            </td>
        </tr>
    </tbody>
</table>
