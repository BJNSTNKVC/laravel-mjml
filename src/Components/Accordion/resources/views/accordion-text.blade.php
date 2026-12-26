<div class="mj-accordion-content">
    <table
        cellpadding="0"
        cellspacing="0"
        style="{{ $styles([
            'width' => '100%',
            'border-bottom' => $border,
        ]) }}"
    >
        <tbody>
            <tr>
                <td
                    @isset($cssClass) class="{{ $cssClass }}" @endisset
                    style="{{ $styles([
                        'background' => $backgroundColor,
                        'font-size' => $fontSize,
                        'font-family' => $fontFamily,
                        'font-weight' => $fontWeight,
                        'letter-spacing' => $letterSpacing,
                        'line-height' => $lineHeight,
                        'color' => $color,
                        'padding' => $padding,
                        'padding-bottom' => $paddingBottom,
                        'padding-left' => $paddingLeft,
                        'padding-right' => $paddingRight,
                        'padding-top' => $paddingTop,
                    ]) }}"
                >
                    {{ $slot ?? '' }}
                </td>
            </tr>
        </tbody>
    </table>
</div>
