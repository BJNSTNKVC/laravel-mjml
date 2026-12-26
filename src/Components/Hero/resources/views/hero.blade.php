@php($ratio = $backgroundRatio())
@php($contentStyles = [
    'padding' => $innerPadding,
    'padding-top' => $innerPaddingTop,
    'padding-left' => $innerPaddingLeft,
    'padding-right' => $innerPaddingRight,
    'padding-bottom' => $innerPaddingBottom,
])
@php($spacerStyles = [
    'width' => '0.01%',
    'padding-bottom' => isset($ratio) ? "{$ratio}%" : null,
    'mso-padding-bottom-alt' => '0',
])

<!--[if mso | IE]>
    <table
        align="center"
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="width: {{ $containerWidth() }}px;"
        width="{{ (int) $containerWidth() }}"
    >
        <tr>
            <td style="line-height: 0; font-size: 0; mso-line-height-rule: exactly;">
                <v:image
                    style="{{ $styles([
                        'border' => '0',
                        'height' => $backgroundHeight,
                        'mso-position-horizontal' => 'center',
                        'position' => 'absolute',
                        'top' => '0',
                        'width' => $backgroundWidth ?: "{$containerWidth()}px",
                        'z-index' => '-3',
                    ]) }}"
                    @isset($backgroundUrl) src="{{ $backgroundUrl }}" @endisset
                    xmlns:v="urn:schemas-microsoft-com:vml"
                />
<![endif]-->
<div
    @isset($align) align="{{ $align }}" @endisset
    @isset($cssClass) class="{{ $cssClass }}" @endisset
    style="margin: 0 auto; max-width: {{ $containerWidth() }}px;"
>
    <table
        border="0"
        cellpadding="0"
        cellspacing="0"
        role="presentation"
        style="width: 100%;"
    >
        <tbody>
            <tr style="vertical-align: top;">
                @if($isFluid)
                    <td style="{{ $styles($spacerStyles) }}"></td>
                @endif
                <td
                    @isset($backgroundUrl) background="{{ $backgroundUrl }}" @endisset
                    style="{{ $styles([
                        'background' => $background,
                        'background-position' => $backgroundPosition,
                        'background-repeat' => 'no-repeat',
                        'border-radius' => $borderRadius,
                        'padding' => $padding,
                        'padding-top' => $paddingTop,
                        'padding-left' => $paddingLeft,
                        'padding-right' => $paddingRight,
                        'padding-bottom' => $paddingBottom,
                        'vertical-align' => $verticalAlign,
                        'height' => isset($fixedHeight) ? "{$fixedHeight}px" : null,
                    ]) }}"
                    @isset($fixedHeight) height="{{ $fixedHeight }}" @endisset
                >
                    <!--[if mso | IE]>
                        <table
                            @isset($align) align="{{ $align }}" @endisset
                            border="0"
                            cellpadding="0"
                            cellspacing="0"
                            style="width: {{ $innerWidth() }}px;"
                            width="{{ (int) $innerWidth() }}"
                        >
                            <tr>
                                <td style="{{ $styles(['background-color' => $innerBackgroundColor, ...$contentStyles]) }}">
                    <![endif]-->
                    <div
                        @isset($align) align="{{ $align }}" @endisset
                        class="mj-hero-content"
                        style="{{ $styles([
                            'background-color' => $innerBackgroundColor,
                            'float' => $align,
                            'margin' => '0px auto',
                            'width' => $width,
                            ...$contentStyles,
                        ]) }}"
                    >
                        <table
                            border="0"
                            cellpadding="0"
                            cellspacing="0"
                            role="presentation"
                            style="width: 100%; margin: 0px;"
                        >
                            <tbody>
                                <tr>
                                    <td>
                                        <table
                                            border="0"
                                            cellpadding="0"
                                            cellspacing="0"
                                            role="presentation"
                                            style="width: 100%; margin: 0px;"
                                        >
                                            <tbody>
                                                @include('mjml::hero-contents')
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!--[if mso | IE]>
                                </td>
                            </tr>
                        </table>
                    <![endif]-->
                </td>
                @if($isFluid)
                    <td style="{{ $styles($spacerStyles) }}"></td>
                @endif
            </tr>
        </tbody>
    </table>
</div>
<!--[if mso | IE]>
            </td>
        </tr>
    </table>
<![endif]-->
