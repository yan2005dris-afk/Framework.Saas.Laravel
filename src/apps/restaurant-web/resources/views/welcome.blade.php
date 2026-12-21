<x-guest-layout>
    @if ($tenant)
        <section class="restaurant-landing" aria-labelledby="landing-title">
            <div class="landing-copy">
                <p class="eyebrow">GOOD FOOD, GOOD FLOW</p>
                <h1 id="landing-title">Welcome to<br><span>{{ $tenant->name }}</span><i>.</i></h1>
                <p class="landing-description">Fresh from our kitchen, ready for your table. Browse the menu and place your order online.</p>
                <div class="landing-actions">
                    <a class="button-primary landing-order-button" href="{{ route('orders.public.catalog') }}" wire:navigate>Explore the menu <span aria-hidden="true">→</span></a>
                    @auth
                        @if (auth()->user()->tenant_id === $tenant->id)
                            <a class="landing-secondary-link" href="{{ route('dashboard') }}" wire:navigate>Team workspace <span aria-hidden="true">↗</span></a>
                        @endif
                    @endauth
                </div>
                <div class="landing-note"><span class="landing-note-mark">✳</span><span>Made with care.<br><strong>Served with a little joy.</strong></span></div>
            </div>
            <div class="landing-art" aria-hidden="true">
                <div class="landing-sun"></div>
                <div class="plate plate-outer"><div class="plate plate-inner"><span class="plate-garnish garnish-one"></span><span class="plate-garnish garnish-two"></span><span class="plate-garnish garnish-three"></span><span class="plate-center">{{ mb_substr($tenant->name, 0, 1) }}</span></div></div>
                <div class="landing-ribbon">FRESH FROM THE PASS <span>✳</span></div>
                <span class="landing-art-caption">A TABLE WORTH<br>COMING BACK TO</span>
            </div>
        </section>
        @auth
            @if (! auth()->user()->tenant_id)
                <div class="landing-notice" role="status">Your account is not connected to a restaurant. Sign out and register your organization to get started.</div>
            @endif
        @else
            <p class="landing-signin">Restaurant team? <a href="{{ route('login') }}" wire:navigate>Sign in to your workspace <span aria-hidden="true">↗</span></a></p>
        @endauth
    @else
        <section class="central-landing" aria-labelledby="landing-title">
            <div class="central-copy">
                <p class="eyebrow">A CALMER WAY TO RUN A RESTAURANT</p>
                <h1 id="landing-title">Make service<br>feel like <span>second nature.</span></h1>
                <p>Orders, menu and team tools, all in one place. Set up your restaurant workspace and keep the good work moving.</p>
                <div class="landing-actions">
                    @auth
                        @if (auth()->user()->tenant)
                            <a class="button-primary landing-order-button" href="{{ auth()->user()->tenant->url(request(), '/dashboard') }}" wire:navigate>Go to {{ auth()->user()->tenant->name }} <span aria-hidden="true">→</span></a>
                        @else
                            <p class="landing-notice" role="status">Your account is not connected to a restaurant. Sign out and create an organization.</p>
                        @endif
                    @else
                        <a class="button-primary landing-order-button" href="{{ route('register') }}" wire:navigate>Create your workspace <span aria-hidden="true">→</span></a>
                        <a class="landing-secondary-link" href="{{ route('login') }}" wire:navigate>Already have a workspace? Sign in</a>
                    @endauth
                </div>
            </div>
            <div class="central-art" aria-hidden="true"><div class="central-orbit orbit-one"></div><div class="central-orbit orbit-two"></div><div class="central-card card-back">MENU <span>✳</span></div><div class="central-card card-front"><small>ON THE PASS</small><strong>Order<br>up.</strong><i>01 / 03</i></div><span class="central-art-caption">GOOD THINGS<br>ARE COOKING</span></div>
        </section>
    @endif
</x-guest-layout>
