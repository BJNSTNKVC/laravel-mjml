@php($title = $isInHead ? '' : $email->title())
@php($preview = $isInHead ? null : $email->preview())

<body
    @isset($id) id="{{ $id }}" @endisset
    @isset($cssClass) class="{{ $cssClass }}" @endisset
    style="word-spacing: normal;@isset($backgroundColor) background-color: {{ $backgroundColor }};@endisset"
>
    {{ $preview }}
    <div
        @if($title !== '') aria-label="{{ $title }}" @endif
        lang="{{ $email->lang }}"
        dir="{{ $email->dir }}"
        role="article"
        aria-roledescription="email"
        style="word-spacing: normal;@isset($backgroundColor) background-color: {{ $backgroundColor }};@endisset"
    >
        {{ $slot }}
    </div>
</body>
