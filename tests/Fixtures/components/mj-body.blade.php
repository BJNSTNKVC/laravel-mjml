@aware([
    'lang' => 'und',
    'dir' => 'auto',
])

<body style="word-spacing: normal;">
    <div
        lang="{{ $lang }}"
        dir="{{ $dir }}"
        role="article"
        aria-roledescription="email"
        style="word-spacing: normal;"
    >
        {{ $slot }}
    </div>
</body>
