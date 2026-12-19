@props(['name'])

<svg {{ $attributes->class(['icon', 'icon-' . $name]) }} aria-hidden="true" focusable="false">
    <use href="{{ asset('ojs-icons.svg') }}#{{ $name }}"></use>
</svg>
