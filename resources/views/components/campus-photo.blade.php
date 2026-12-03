@props(['alt' => ''])

{{-- Campus photo with a maroon tint. Put it inside a parent that has "relative overflow-hidden".
     Tint strength: change bg-maroon-700/60 to /40 (lighter photo) or /80 (darker photo). --}}
<img src="{{ asset('images/pupcc.jpg') }}" alt="{{ $alt }}" class="absolute inset-0 h-full w-full object-cover grayscale"
    style="object-position: 50% 70%" fetchpriority="high">
<div class="absolute inset-0 bg-maroon-700/60"></div>
<div class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-maroon-950/85 to-transparent"></div>