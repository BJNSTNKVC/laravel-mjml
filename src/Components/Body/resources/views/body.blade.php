<body
    @isset($id) id="{{ $id }}" @endisset
    @isset($cssClass) class="{{ $cssClass }}" @endisset
    style="word-spacing: normal;@isset($backgroundColor) background-color: {{ $backgroundColor }};@endisset"
>
    <div
        lang="{{ $email->lang }}"
        dir="{{ $email->dir }}"
        role="article"
        aria-roledescription="email"
        style="word-spacing: normal;@isset($backgroundColor) background-color: {{ $backgroundColor }};@endisset"
    >
        {{ $slot }}
    </div>
</body>
