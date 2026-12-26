@if($folds)
    <!--[if !mso]><!-->
    <input
        class="mj-menu-checkbox"
        id="{{ $checkbox }}"
        style="display: none !important; max-height: 0; visibility: hidden;"
        type="checkbox"
    >
    <!--<![endif]-->
    <div
        class="mj-menu-trigger"
        style="display: none; max-height: 0px; max-width: 0px; font-size: 0px; overflow: hidden;"
    >
        <label
            align="{{ $icoAlign }}"
            class="mj-menu-label"
            for="{{ $checkbox }}"
            style="{{ $styles([
                'display' => 'block',
                'cursor' => 'pointer',
                'mso-hide' => 'all',
                '-moz-user-select' => 'none',
                'user-select' => 'none',
                'color' => $icoColor,
                'font-size' => $icoFontSize,
                'font-family' => $icoFontFamily,
                'text-transform' => $icoTextTransform,
                'text-decoration' => $icoTextDecoration,
                'line-height' => $icoLineHeight,
                'padding' => $icoPadding,
                'padding-top' => $icoPaddingTop,
                'padding-right' => $icoPaddingRight,
                'padding-bottom' => $icoPaddingBottom,
                'padding-left' => $icoPaddingLeft,
            ]) }}"
        >
            <span
                class="mj-menu-icon-open"
                style="mso-hide: all;"
            >
                {{ $icoOpen }}
            </span>
            <span
                class="mj-menu-icon-close"
                style="display: none; mso-hide: all;"
            >
                {{ $icoClose }}
            </span>
        </label>
    </div>
@endif
<div class="mj-inline-links">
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
    {{ $slot }}
    <!--[if mso | IE]>
            </tr>
        </table>
    <![endif]-->
</div>
