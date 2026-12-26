<!--[if mso | IE]>
    <td
        class="{{ $outlookClass() }}"
        style="{{ $styles([
            'padding' => $padding,
            'padding-top' => $paddingTop,
            'padding-left' => $paddingLeft,
            'padding-right' => $paddingRight,
            'padding-bottom' => $paddingBottom,
        ]) }}"
    >
<![endif]-->
<a
    class="{{ $class }}"
    @if($link() !== null) href="{{ $link() }}" @endif
    @isset($name) name="{{ $name }}" @endisset
    @isset($rel) rel="{{ $rel }}" @endisset
    style="{{ $styles([
        'display' => 'inline-block',
        'color' => $color,
        'font-family' => $fontFamily,
        'font-size' => $fontSize,
        'font-style' => $fontStyle,
        'font-weight' => $fontWeight,
        'letter-spacing' => $letterSpacing,
        'line-height' => $lineHeight,
        'text-decoration' => $textDecoration,
        'text-transform' => $textTransform,
        'padding' => $padding,
        'padding-top' => $paddingTop,
        'padding-left' => $paddingLeft,
        'padding-right' => $paddingRight,
        'padding-bottom' => $paddingBottom,
    ]) }}"
    target="{{ $target }}"
>
    {{ $slot }}
</a>
<!--[if mso | IE]>
    </td>
<![endif]-->
