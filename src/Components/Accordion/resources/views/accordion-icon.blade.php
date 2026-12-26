@php($icon = $styles([
    'display' => 'none',
    'width' => $iconWidth,
    'height' => $iconHeight,
]))

<!--[if !mso | IE]><!-->
<td
    class="mj-accordion-ico"
    style="{{ $styles([
        'padding' => '16px',
        'background' => $backgroundColor,
        'vertical-align' => $iconAlign,
    ]) }}"
>
    <img
        @isset($iconWrappedAlt) alt="{{ $iconWrappedAlt }}" @endisset
        class="mj-accordion-more"
        @isset($iconWrappedUrl) src="{{ $iconWrappedUrl }}" @endisset
        style="{{ $icon }}"
    >
    <img
        @isset($iconUnwrappedAlt) alt="{{ $iconUnwrappedAlt }}" @endisset
        class="mj-accordion-less"
        @isset($iconUnwrappedUrl) src="{{ $iconUnwrappedUrl }}" @endisset
        style="{{ $icon }}"
    >
</td>
<!--<![endif]-->
