@php($linked = filled($href))

<table
    border="0"
    cellpadding="0"
    cellspacing="0"
    @isset($class) class="{{ $class }}" @endisset
    role="presentation"
    style="border-collapse: collapse; border-spacing: 0px;"
>
    <tbody>
        <tr>
            <td
                @isset($class) class="{{ $class }}" @endisset
                style="width: {{ $contentWidth() }}px;"
            >
                @if($linked)
                    <a
                        href="{{ $href }}"
                        @isset($name) name="{{ $name }}" @endisset
                        @isset($rel) rel="{{ $rel }}" @endisset
                        target="{{ $target }}"
                        @isset($title) title="{{ $title }}" @endisset
                    >
                @endif
                <img
                    alt="{{ $alt }}"
                    @if($outlookHeight() !== null) height="{{ $outlookHeight() }}" @endif
                    @isset($sizes) sizes="{{ $sizes }}" @endisset
                    @isset($src) src="{{ $src }}" @endisset
                    @isset($srcset) srcset="{{ $srcset }}" @endisset
                    style="{{ $styles([
                        'border' => $border,
                        'border-left' => $borderLeft,
                        'border-right' => $borderRight,
                        'border-top' => $borderTop,
                        'border-bottom' => $borderBottom,
                        'border-radius' => $borderRadius,
                        'display' => 'block',
                        'outline' => 'none',
                        'text-decoration' => 'none',
                        'height' => $height,
                        'max-height' => $maxHeight,
                        'width' => '100%',
                        'font-size' => $fontSize,
                    ]) }}"
                    @isset($title) title="{{ $title }}" @endisset
                    @isset($usemap) usemap="{{ $usemap }}" @endisset
                    width="{{ $contentWidth() }}"
                >
                @if($linked)
                    </a>
                @endif
            </td>
        </tr>
    </tbody>
</table>
