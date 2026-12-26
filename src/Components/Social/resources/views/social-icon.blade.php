<td
    style="{{ $styles([
        'padding' => $padding,
        'padding-top' => $paddingTop,
        'padding-right' => $paddingRight,
        'padding-bottom' => $paddingBottom,
        'padding-left' => $paddingLeft,
        'vertical-align' => $verticalAlign,
    ]) }}"
>
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="{{ $styles([
            'background' => $iconColor(),
            'border-radius' => $borderRadius,
            'width' => $cellWidth,
        ]) }}"
    >
        <tbody>
            <tr>
                <td
                    style="{{ $styles([
                        'padding' => $iconPadding,
                        'font-size' => '0',
                        'height' => $cellHeight,
                        'vertical-align' => 'middle',
                        'width' => $cellWidth,
                    ]) }}"
                >
                    @if($link() !== null)
                        <a
                            href="{{ $link() }}"
                            @isset($rel) rel="{{ $rel }}" @endisset
                            target="{{ $target }}"
                        >
                    @endif
                    <img
                        alt="{{ $alt }}"
                        @isset($title) title="{{ $title }}" @endisset
                        @if($icon() !== null) src="{{ $icon() }}" @endif
                        style="{{ $styles([
                            'border' => $border,
                            'border-radius' => $borderRadius,
                            'display' => 'block',
                        ]) }}"
                        @isset($imageWidth) width="{{ $imageWidth }}" @endisset
                        @if(filled($sizes)) sizes="{{ $sizes }}" @endif
                        @if(filled($srcset)) srcset="{{ $srcset }}" @endif
                    >
                    @if($link() !== null)
                        </a>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</td>
