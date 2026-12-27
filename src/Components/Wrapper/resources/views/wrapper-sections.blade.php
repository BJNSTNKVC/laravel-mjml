@foreach($slot->parts() as $part)
    @if($slot->leavesAsIs($part))
        {{ $part }}
    @else
        <!--[if mso | IE]>
            <tr>
                <td
                    @isset($part->align) align="{{ $part->align }}" @endisset
                    class="{{ $part->outlookClass() }}"
                    width="{{ $containerWidth() }}px"
                >
        <![endif]-->
        {{ $part }}
        <!--[if mso | IE]>
                </td>
            </tr>
        <![endif]-->
    @endif
@endforeach
