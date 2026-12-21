<x-mjml {{ $attributes->merge(['lang' => 'en']) }}>
    <x-mj-body background-color="#ffffff">
        {{ $slot }}
        @include('footer')
    </x-mj-body>
</x-mjml>
