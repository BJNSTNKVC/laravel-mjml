<!--[if mso | IE]>
    <tr>
<![endif]-->
@foreach($slot->parts() as $part)
    @if($slot->leavesAsIs($part))
        {{ $part }}
    @else
        <!--[if mso | IE]>
            <td
                @isset($part->align) align="{{ $part->align }}" @endisset
                class="{{ $part->outlookClass() }}"
                style="{{ $styles($part->outlookStyles()) }}"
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
<![endif]-->
