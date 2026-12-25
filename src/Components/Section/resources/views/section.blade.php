@use('Bjnstnkvc\Mjml\View\BodyComponent')
@php($wide = $fullWidth === 'full-width')
@php($rounded = filled($borderRadius))
@php($innerBackground = $wide ? [] : $background)

@if($wide)
    <table
        align="center"
        @isset($cssClass) class="{{ $cssClass }}" @endisset
        @isset($backgroundUrl) background="{{ $backgroundUrl }}" @endisset
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="{{ $styles([...$background, 'width' => '100%']) }}"
    >
        <tbody>
            <tr>
                <td>
@endif
<!--[if mso | IE]>
    @includeWhen($wide && isset($backgroundUrl), 'mjml::section-background')
    <table
        align="center"
        border="0"
        cellpadding="0"
        cellspacing="0"
        class="{{ $outlookClass() }}"
        role="presentation"
        style="width: {{ $containerWidth() }}px;"
        width="{{ (int) $containerWidth() }}"
        @if(filled($backgroundColor)) bgcolor="{{ $backgroundColor }}" @endif
    >
        <tr>
            <td style="line-height: 0px; font-size: 0px; mso-line-height-rule: exactly;">
                @includeWhen(! $wide && isset($backgroundUrl), 'mjml::section-background')
<![endif]-->
<div
    @if(! $wide && isset($cssClass)) class="{{ $cssClass }}" @endif
    style="{{ $styles([
        ...$innerBackground,
        'margin' => '0px auto',
        'max-width' => "{$containerWidth()}px",
        'border-radius' => $borderRadius,
        'overflow' => $rounded ? 'hidden' : null,
    ]) }}"
>
    @isset($backgroundUrl)
        <div style="line-height: 0; font-size: 0;">
    @endisset
    <table
        align="center"
        @if(! $wide && isset($backgroundUrl)) background="{{ $backgroundUrl }}" @endif
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="{{ $styles([
            ...$innerBackground,
            'width' => '100%',
            'border-collapse' => $rounded ? 'separate' : null,
        ]) }}"
    >
        <tbody>
            <tr>
                <td
                    style="{{ $styles([
                        'border' => $border,
                        'border-bottom' => $borderBottom,
                        'border-left' => $borderLeft,
                        'border-right' => $borderRight,
                        'border-top' => $borderTop,
                        'border-radius' => $borderRadius,
                        'direction' => $direction,
                        'font-size' => '0px',
                        'padding' => $padding,
                        'padding-bottom' => $paddingBottom,
                        'padding-left' => $paddingLeft,
                        'padding-right' => $paddingRight,
                        'padding-top' => $paddingTop,
                        'text-align' => $textAlign,
                    ]) }}"
                >
                    <!--[if mso | IE]>
                        <table role="presentation" border="0" cellpadding="0" cellspacing="0">
                            <tr>
                    <![endif]-->
                    @foreach($slot->parts() as $part)
                        @if(! $part instanceof BodyComponent || $part->isRaw())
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
                        </table>
                    <![endif]-->
                </td>
            </tr>
        </tbody>
    </table>
    @isset($backgroundUrl)
        </div>
    @endisset
</div>
<!--[if mso | IE]>
                @if(! $wide && isset($backgroundUrl))
                    </v:textbox>
                    </v:rect>
                @endif
            </td>
        </tr>
    </table>
    @if($wide && isset($backgroundUrl))
        </v:textbox>
        </v:rect>
    @endif
<![endif]-->
@if($wide)
                </td>
            </tr>
        </tbody>
    </table>
@endif
