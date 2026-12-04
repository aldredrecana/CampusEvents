<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg border border-maroon-200 bg-white px-4 py-2.5 text-sm font-semibold text-maroon-800 shadow-sm transition hover:bg-maroon-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
