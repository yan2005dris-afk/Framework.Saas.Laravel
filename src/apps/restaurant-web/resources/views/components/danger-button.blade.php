<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-error-600 focus:ring-2 focus:ring-error-500 focus:ring-offset-2 focus:outline-none disabled:opacity-50']) }}>
    {{ $slot }}
</button>
