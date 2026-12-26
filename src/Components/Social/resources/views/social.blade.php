@use('Bjnstnkvc\Mjml\View\BodyComponent')

@if($isHorizontal)
    <!--[if mso | IE]>
        <table
            align="{{ $align }}"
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
                <td>
            <![endif]-->
            <table
                align="{{ $align }}"
                border="0"
                cellpadding="0"
                cellspacing="0"
                role="presentation"
                style="float: none; display: inline-table;"
            >
                <tbody>
                    {{ $part }}
                </tbody>
            </table>
            <!--[if mso | IE]>
                </td>
            <![endif]-->
        @endif
    @endforeach
    <!--[if mso | IE]>
            </tr>
        </table>
    <![endif]-->
@else
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="margin: 0px;"
    >
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
@endif
