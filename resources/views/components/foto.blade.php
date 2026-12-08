@props(['path' => null, 'alt' => ''])
@if ($path && is_file(public_path(ltrim($path, '/'))))
    <img {{ $attributes->class('foto') }} src="{{ asset(ltrim($path, '/')) }}" alt="{{ $alt }}">
@else
    <span {{ $attributes->class('foto kosong') }} role="img" aria-label="{{ $alt }}">{{ $alt }}</span>
@endif
