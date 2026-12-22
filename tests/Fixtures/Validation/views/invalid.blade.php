{{-- <x-mj-text>
    Not compiled --}}
<x-mjml>
    <x-mj-body>
        <x-mj-section>
            <x-mj-column>
                <x-mj-text>@verbatim
                    <x-mj-text>
                @endverbatim</x-mj-text><x-mj-text
                    align="center"
                    colour="red"
                >Lorem ipsum</x-mj-text>
                @foreach([1, 2] as $item)
                    <x-notice />
                @endforeach
            </x-mj-column>
        </x-mj-section>
    </x-mj-body>
</x-mjml>
