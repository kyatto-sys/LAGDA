{{--
    COMPONENT (Breeze): Ang red error message na lumalabas sa ilalim ng isang input kapag may mali (hal. maling password).
--}}
@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-sm text-red-600 space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
