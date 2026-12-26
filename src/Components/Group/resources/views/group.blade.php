@use('Bjnstnkvc\Mjml\View\BodyComponent')
<div
    class="{{ $class }}"
    style="{{ $styles([
        'font-size' => '0',
        'line-height' => '0',
        'text-align' => 'left',
        'display' => 'inline-block',
        'width' => '100%',
        'direction' => $direction,
        'vertical-align' => $verticalAlign,
        'background-color' => $backgroundColor,
    ]) }}"
>
    <!--[if mso | IE]>
        <table
            @if(filled($backgroundColor) && $backgroundColor !== 'none') bgcolor="{{ $backgroundColor }}" @endif
            border="0"
            cellpadding="0"
            cellspacing="0"
            role="presentation"
        >
            <tr>
    <![endif]-->
    @foreach($slot->parts() as $part)
        @if(! $part instanceof BodyComponent || $part->isRaw())
            {{ $part }}
        @else
            <!--[if mso | IE]>
                <td
                    style="{{ $styles([
                        'align' => $part->align ?? null,
                        'vertical-align' => $part->verticalAlign ?? null,
                        'width' => $part->outlookStyles()['width'] ?? null,
                    ]) }}"
                >
            <![endif]-->
            {{ $part }}
            <!--[if mso | IE]>
                </td>
            <![endif]-->
        @endif
    @endforeach
    <!--[if mso | IE]>
            </tr>
        </table>
    <![endif]-->
</div>
