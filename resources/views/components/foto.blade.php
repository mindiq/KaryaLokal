@props(['path' => null, 'alt' => ''])
@if ($path && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:image/')))
    <img {{ $attributes->class('foto') }} src="{{ $path }}" alt="{{ $alt }}">
@elseif ($path && is_file(public_path(ltrim($path, '/'))))
    <img {{ $attributes->class('foto') }} src="{{ asset(ltrim($path, '/')) }}" alt="{{ $alt }}">
@else
    <span {{ $attributes->class('foto kosong') }} role="img" aria-label="{{ $alt }}">{{ $alt }}</span>
@endif
