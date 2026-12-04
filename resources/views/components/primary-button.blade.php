<button
    {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg border border-transparent bg-maroon-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-800 active:bg-maroon-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-400 focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
