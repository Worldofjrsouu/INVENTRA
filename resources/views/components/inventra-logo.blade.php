@props([
    'showTagline' => true,
    'size' => 'md',
])

@php
    $imgHeight = $size === 'lg' ? 48 : ($size === 'sm' ? 28 : 38);
    $taglineSize = $size === 'lg' ? '12.5px' : ($size === 'sm' ? '10px' : '11.5px');
@endphp

<div class="inv-official-logo-wrap" style="display:inline-flex; flex-direction:column; align-items:flex-start; gap:3px; line-height:1.1; background:transparent;">
    <img
        src="{{ asset('images/inventra-logo.png') }}"
        alt="INVENTRA"
        class="inv-logo-img inv-logo-light"
        style="height:{{ $imgHeight }}px; width:auto; max-width:100%; object-fit:contain; display:block;"
    >
    <img
        src="{{ asset('images/inventra-logo-dark.png') }}"
        alt="INVENTRA"
        class="inv-logo-img inv-logo-dark"
        style="height:{{ $imgHeight }}px; width:auto; max-width:100%; object-fit:contain; display:none;"
    >
    @if($showTagline)
        <span class="inv-logo-tagline" style="font-size:{{ $taglineSize }}; font-weight:600; color:#2563EB; letter-spacing:0.02em; white-space:nowrap;">
            Smarter Inventory. Better Control.
        </span>
    @endif
</div>
