<table
    cellpadding="0"
    cellspacing="0"
    class="mj-accordion"
    style="{{ $styles([
        'width' => '100%',
        'border-collapse' => 'collapse',
        'border' => $border,
        'border-bottom' => 'none',
        'font-family' => $fontFamily,
    ]) }}"
>
    <tbody>
        {{ $slot }}
    </tbody>
</table>
