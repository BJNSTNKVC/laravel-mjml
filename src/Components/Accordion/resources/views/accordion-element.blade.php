<tr @isset($cssClass) class="{{ $cssClass }}" @endisset>
    <td
        style="{{ $styles([
            'padding' => '0px',
            'background-color' => $backgroundColor,
        ]) }}"
    >
        <label
            class="mj-accordion-element"
            style="{{ $styles([
                'font-size' => '13px',
                'font-family' => $fontFamily,
            ]) }}"
        >
            <!--[if !mso | IE]><!-->
            <input
                class="mj-accordion-checkbox"
                style="display: none;"
                type="checkbox"
            >
            <!--<![endif]-->
            <div>
                {{ $emptyTitle }}
                {{ $slot }}
                {{ $emptyText }}
            </div>
        </label>
    </td>
</tr>
