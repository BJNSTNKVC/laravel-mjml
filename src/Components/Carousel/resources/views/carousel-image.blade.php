@php($linked = filled($href))

<div
    class="{{ $class }}"
    @if(! $isFirst) style="display: none; mso-hide: all;" @endif
>
    @if($linked)
        <a
            href="{{ $href }}"
            @isset($rel) rel="{{ $rel }}" @endisset
            target="_blank"
        >
    @endif
    <img
        alt="{{ $alt }}"
        border="0"
        @isset($src) src="{{ $src }}" @endisset
        style="{{ $styles([
            'border-radius' => $borderRadius,
            'display' => 'block',
            'width' => "{$fullWidth}px",
            'max-width' => '100%',
            'height' => 'auto',
        ]) }}"
        @isset($title) title="{{ $title }}" @endisset
        width="{{ $wholeWidth }}"
    >
    @if($linked)
        </a>
    @endif
</div>
