@props(['name'])

@if ($name === 'brand')
    <img src="{{ asset('logo-i-tech.png') }}" alt="I-Tech" {{ $attributes->class('icon-brand') }}>
@else
    <svg {{ $attributes->class(['icon', 'icon-' . $name]) }} aria-hidden="true" focusable="false">
        <use href="{{ asset('ojs-icons.svg') }}#{{ $name }}"></use>
    </svg>
@endif
