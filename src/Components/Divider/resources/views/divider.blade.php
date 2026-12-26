@php($margin = match ($align) {
    'left' => '0px',
    'right' => '0px 0px 0px auto',
    default => '0px auto',
})
@php($line = [
    'border-top' => "{$borderStyle} {$borderWidth} {$borderColor}",
    'font-size' => '1px',
    'margin' => $margin,
])

<p
    style="{{ $styles([
        ...$line,
        'width' => $width,
    ]) }}"
></p>
<!--[if mso | IE]>
    <table
        align="{{ $align }}"
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="{{ $styles([
            ...$line,
            'width' => $outlookWidth(),
        ]) }}"
        width="{{ $outlookWidth() }}"
    >
        <tr>
            <td style="height: 0; line-height: 0;">&nbsp;</td>
        </tr>
    </table>
<![endif]-->
