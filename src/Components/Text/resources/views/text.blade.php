@php($tall = filled($height))

@if($tall)
    <!--[if mso | IE]>
        <table
            role="presentation"
            border="0"
            cellpadding="0"
            cellspacing="0"
        >
            <tr>
                <td
                    height="{{ $height }}"
                    style="vertical-align: top; height: {{ $height }};"
                >
    <![endif]-->
@endif
<div
    style="{{ $styles([
        'font-family' => $fontFamily,
        'font-size' => $fontSize,
        'font-style' => $fontStyle,
        'font-weight' => $fontWeight,
        'letter-spacing' => $letterSpacing,
        'line-height' => $lineHeight,
        'text-align' => $align,
        'text-decoration' => $textDecoration,
        'text-transform' => $textTransform,
        'color' => $color,
        'height' => $height,
    ]) }}"
>{{ $slot }}</div>
@if($tall)
    <!--[if mso | IE]>
                </td>
            </tr>
        </table>
    <![endif]-->
@endif
