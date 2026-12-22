@props(['title'])

<x-mj-column {{ $attributes->merge(['background-color' => '#f4f4f4']) }}>
    <x-mj-text>{{ $title }}</x-mj-text>
</x-mj-column>
