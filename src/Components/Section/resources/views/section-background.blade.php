<v:rect
    style="{{ $wide ? 'mso-width-percent: 1000;' : "width: {$containerWidth()}px;" }}"
    xmlns:v="urn:schemas-microsoft-com:vml"
    fill="true"
    stroke="false"
>
    <v:fill
        origin="{{ $fill['position'] }}"
        position="{{ $fill['position'] }}"
        src="{{ $backgroundUrl }}"
        @isset($backgroundColor) color="{{ $backgroundColor }}" @endisset
        type="{{ $fill['type'] }}"
        @isset($fill['size']) size="{{ $fill['size'] }}" @endisset
        @isset($fill['aspect']) aspect="{{ $fill['aspect'] }}" @endisset
    />
    <v:textbox
        style="mso-fit-shape-to-text: true"
        inset="0,0,0,0"
    >
