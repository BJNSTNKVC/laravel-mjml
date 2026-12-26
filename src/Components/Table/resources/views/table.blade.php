<table
    border="0"
    cellpadding="{{ $cellpadding }}"
    cellspacing="{{ $cellspacing }}"
    @isset($role) role="{{ $role }}" @endisset
    style="{{ $styles([
        'color' => $color,
        'font-family' => $fontFamily,
        'font-size' => $fontSize,
        'line-height' => $lineHeight,
        'table-layout' => $tableLayout,
        'width' => $width,
        'border' => $border,
        'border-collapse' => $hasCellspacing() ? 'separate' : null,
    ]) }}"
    @if($tableWidth() !== null) width="{{ $tableWidth() }}" @endif
>
    {{ $slot }}
</table>
