@use('Bjnstnkvc\Mjml\View\BodyComponent')
@foreach($slot->parts() as $part)
    @if(! $part instanceof BodyComponent || $part->isRaw())
        {{ $part }}
    @else
        <tr>
            <td
                @isset($part->align) align="{{ $part->align }}" @endisset
                @isset($part->containerBackgroundColor) background="{{ $part->containerBackgroundColor }}" @endisset
                @isset($part->cssClass) class="{{ $part->cssClass }}" @endisset
                style="{{ $styles([
                    'background' => $part->containerBackgroundColor ?? null,
                    'font-size' => '0px',
                    'padding' => $part->padding ?? null,
                    'padding-top' => $part->paddingTop ?? null,
                    'padding-right' => $part->paddingRight ?? null,
                    'padding-bottom' => $part->paddingBottom ?? null,
                    'padding-left' => $part->paddingLeft ?? null,
                    'word-break' => 'break-word',
                ]) }}"
            >
                {{ $part }}
            </td>
        </tr>
    @endif
@endforeach
