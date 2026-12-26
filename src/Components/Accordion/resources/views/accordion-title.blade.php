<div class="mj-accordion-title">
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
                @includeUnless($isIconLast, 'mjml::accordion-icon')
                <td
                    @isset($cssClass) class="{{ $cssClass }}" @endisset
                    style="{{ $styles([
                        'width' => '100%',
                        'background-color' => $backgroundColor,
                        'color' => $color,
                        'font-size' => $fontSize,
                        'font-family' => $fontFamily,
                        'font-weight' => $fontWeight,
                        'padding' => $padding,
                        'padding-bottom' => $paddingBottom,
                        'padding-left' => $paddingLeft,
                        'padding-right' => $paddingRight,
                        'padding-top' => $paddingTop,
                    ]) }}"
                >
                    {{ $slot ?? '' }}
                </td>
                @includeWhen($isIconLast, 'mjml::accordion-icon')
            </tr>
        </tbody>
    </table>
</div>
