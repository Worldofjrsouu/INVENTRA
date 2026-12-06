@props([
    'showTagline' => false,
    'size' => 'md',
])

@php
    $iconSize = $size === 'lg' ? 44 : ($size === 'sm' ? 28 : 36);
    $fontSize = $size === 'lg' ? '22px' : ($size === 'sm' ? '15px' : '18px');
@endphp

<div style="display:inline-flex; align-items:center; gap:10px; line-height:1.1;">
    <svg width="{{ $iconSize }}" height="{{ $iconSize }}" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink:0;">
        <rect width="40" height="40" rx="10" fill="#0F172A"/>
        <path d="M20 7L31 13.2V26.8L20 33L9 26.8V13.2L20 7Z" stroke="#2563EB" stroke-width="2.2" stroke-linejoin="round"/>
        <path d="M9 13.2L20 19.5L31 13.2" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
        <path d="M20 19.5V33" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
        <rect x="23" y="21" width="5" height="2.4" rx="1.2" fill="#2563EB"/>
        <rect x="23" y="25" width="5" height="2.4" rx="1.2" fill="#2563EB"/>
    </svg>
    <div style="display:flex; flex-direction:column;">
        <span style="font-size:{{ $fontSize }}; font-weight:800; letter-spacing:0.1em; text-transform:uppercase; color:inherit;">
            INVENTRA
        </span>
        @if($showTagline)
            <span style="font-size:11px; font-weight:600; color:#2563eb; letter-spacing:0.03em; margin-top:2px;">
                Smarter Inventory. Better Control.
            </span>
        @endif
    </div>
</div>
