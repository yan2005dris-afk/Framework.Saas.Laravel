@props(['name'])

<svg
    {{ $attributes->except('class') }}
    class="{{ $attributes->get('class', 'size-5') }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
>
    @switch($name)
        @case('grid')
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            @break

        @case('orders')
            <path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2Z" />
            <path d="M9 7h6M9 11h6M9 15h3" />
            @break

        @case('box')
            <path d="m4 8 8-4 8 4-8 4-8-4Z" />
            <path d="m4 12 8 4 8-4M4 16l8 4 8-4" />
            @break

        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 11h18" />
            @break

        @case('table')
            <rect x="3" y="7" width="18" height="3" rx="1" />
            <path d="M6 10v9M18 10v9M3 19h18M8 4h8v3" />
            @break

        @case('users')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 20v-1a5.5 5.5 0 0 1 11 0v1" />
            <path d="M16 5.5a3 3 0 0 1 0 5.8M17 15a4.5 4.5 0 0 1 3.5 4.4v.6" />
            @break

        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
            @break

        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
            @break

        @case('moon')
            <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
            @break

        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break

        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break

        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="m16 17 5-5-5-5M21 12H9" />
            @break

        @case('x')
            <path d="M18 6 6 18M6 6l12 12" />
            @break

        @case('dots')
            <circle cx="5" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="12" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="19" cy="12" r="1" fill="currentColor" stroke="none" />
            @break

        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break

        @case('arrow-right')
            <path d="M5 12h14M13 6l6 6-6 6" />
            @break

        @case('arrow-up-right')
            <path d="M7 17 17 7M8 7h9v9" />
            @break

        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break

        @case('check')
            <path d="m5 12 5 5L20 7" />
            @break

        @case('utensils')
            <path d="M7 2v20M4 2v5a3 3 0 0 0 6 0V2" />
            <path d="M17 2c2 2 3 5 3 8s-1 4-3 4v8" />
            @break
    @endswitch
</svg>
