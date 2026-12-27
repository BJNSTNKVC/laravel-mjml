<td
    class="{{ $name }}-icons-cell"
    style="font-size: 0px; display: none; mso-hide: all; padding: 0px;"
>
    <div
        class="mj-carousel-{{ $direction }}-icons"
        style="display: none; mso-hide: all;"
    >
        @foreach($images as $image)
            <label
                class="mj-carousel-{{ $direction }} mj-carousel-{{ $direction }}-{{ $loop->iteration }}"
                for="{{ $name }}-radio-{{ $loop->iteration }}"
            >
                <img
                    alt="{{ $direction }}"
                    src="{{ $icon }}"
                    style="{{ $styles([
                        'display' => 'block',
                        'width' => $iconWidth,
                        'height' => 'auto',
                    ]) }}"
                    @isset($iconImageWidth) width="{{ $iconImageWidth }}" @endisset
                >
            </label>
        @endforeach
    </div>
</td>
