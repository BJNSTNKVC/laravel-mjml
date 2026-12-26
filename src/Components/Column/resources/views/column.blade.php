@use('Bjnstnkvc\Mjml\View\BodyComponent')
@php($padded = isset($padding) || isset($paddingBottom) || isset($paddingLeft) || isset($paddingRight) || isset($paddingTop))
@php($table = [
    'background-color' => $backgroundColor,
    'border' => $border,
    'border-bottom' => $borderBottom,
    'border-left' => $borderLeft,
    'border-radius' => $borderRadius,
    'border-right' => $borderRight,
    'border-top' => $borderTop,
    'vertical-align' => $verticalAlign,
    'border-collapse' => filled($borderRadius) ? 'separate' : null,
])
@php($innerTable = [
    'background-color' => $innerBackgroundColor,
    'border' => $innerBorder,
    'border-bottom' => $innerBorderBottom,
    'border-left' => $innerBorderLeft,
    'border-radius' => $innerBorderRadius,
    'border-right' => $innerBorderRight,
    'border-top' => $innerBorderTop,
])
@php($innerStyles = $padded ? $innerTable : $table)
@php($innerCollapse = filled($innerBorderRadius) ? 'separate' : ($innerStyles['border-collapse'] ?? null))

<div
    class="{{ $class }}"
    style="{{ $styles([
        'font-size' => '0px',
        'text-align' => 'left',
        'direction' => $direction,
        'display' => 'inline-block',
        'vertical-align' => $verticalAlign,
        'width' => $phoneWidth,
        'padding' => $phonePadding,
    ]) }}"
>
    @if($padded)
        <table
            border="0"
            cellpadding="0"
            cellspacing="0"
            role="presentation"
            width="100%"
            @if(filled($borderRadius)) style="border-collapse: separate;" @endif
        >
            <tbody>
                <tr>
                    <td
                        style="{{ $styles([
                            ...$table,
                            'padding' => $padding,
                            'padding-top' => $paddingTop,
                            'padding-right' => $paddingRight,
                            'padding-bottom' => $paddingBottom,
                            'padding-left' => $paddingLeft,
                        ]) }}"
                    >
    @endif
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="{{ $styles([
            ...$innerStyles,
            'border-collapse' => $innerCollapse,
        ]) }}"
        width="100%"
    >
        <tbody>
            @foreach($slot->parts() as $part)
                @if(! $part instanceof BodyComponent || $part->isRaw())
                    {{ $part }}
                @else
                    <tr>
                        <td
                            @isset($part->align) align="{{ $part->align }}" @endisset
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
        </tbody>
    </table>
    @if($padded)
                    </td>
                </tr>
            </tbody>
        </table>
    @endif
</div>
