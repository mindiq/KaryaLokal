@props(['path' => null, 'alt' => ''])
@if ($path && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:image/')))
    <img {{ $attributes->class('foto') }} src="{{ $path }}" alt="{{ $alt }}" onerror="this.onerror=null;const placeholder=document.createElement('span');placeholder.className='foto kosong';placeholder.setAttribute('role','img');placeholder.setAttribute('aria-label',this.alt);placeholder.textContent=this.alt||'Gambar tidak tersedia';this.replaceWith(placeholder)">
@elseif ($path && is_file(public_path(ltrim($path, '/'))))
    <img {{ $attributes->class('foto') }} src="{{ asset(ltrim($path, '/')) }}" alt="{{ $alt }}" onerror="this.onerror=null;const placeholder=document.createElement('span');placeholder.className='foto kosong';placeholder.setAttribute('role','img');placeholder.setAttribute('aria-label',this.alt);placeholder.textContent=this.alt||'Gambar tidak tersedia';this.replaceWith(placeholder)">
@else
    <span {{ $attributes->class('foto kosong') }} role="img" aria-label="{{ $alt }}">{{ $alt }}</span>
@endif
