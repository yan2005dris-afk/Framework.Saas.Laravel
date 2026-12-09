@section('page-title', 'Team')
<x-app-layout>
    <section class="management-page staff-page">
        <div class="operations-intro"><div><p class="eyebrow">YOUR RESTAURANT · PEOPLE</p><h1>Meet the team<span>.</span></h1><p>Give each person the access they need to keep service flowing.</p></div><a href="#add-staff" class="button-primary"><span class="button-plus">＋</span> Add team member</a></div>
        @if (session('status'))<div class="operation-alert operation-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="operation-alert operation-error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="management-layout staff-management-layout">
            <section class="management-list-card" aria-labelledby="team-list-title">
                <div class="management-list-heading flex-wrap gap-3"><div><p class="eyebrow">THE CREW</p><h2 id="team-list-title">People at {{ $tenant->name }}</h2></div><div class="flex flex-wrap items-center gap-3"><form method="GET" role="search" class="flex items-center gap-2"><label class="sr-only" for="staff-search">Search team</label><input id="staff-search" type="search" name="q" value="{{ $search }}" placeholder="Search team…" class="min-h-9 w-40 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"><button type="submit" class="min-h-9 rounded-lg bg-gray-100 px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10">Search</button></form><span class="result-count">{{ $staff->total() }} {{ \Illuminate\Support\Str::plural('person', $staff->total()) }}</span></div></div>
                @forelse ($staff as $member)
                    <article class="staff-member-row">
                        <span class="staff-avatar" aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>
                        <div class="staff-member-info"><strong>{{ $member->name }}</strong><a href="mailto:{{ $member->email }}">{{ $member->email }}</a></div>
                        <span @class(['staff-role-badge', 'staff-role-owner' => $member->role === \App\Models\User::ROLE_OWNER, 'staff-role-cashier' => $member->role === \App\Models\User::ROLE_CASHIER, 'staff-role-kitchen' => $member->role === \App\Models\User::ROLE_KITCHEN])>{{ ucfirst($member->role) }}</span>
                    </article>
                @empty
                    <div class="management-empty"><span aria-hidden="true">✳</span><h3>Good teams grow together</h3><p>Add the people who help your restaurant run.</p><a href="#add-staff" class="text-link">Add a team member <span aria-hidden="true">→</span></a></div>
                @endforelse
                @if ($staff->hasPages())<div class="orders-pagination">{{ $staff->links() }}</div>@endif
            </section>

            <aside class="add-product-card add-staff-card" id="add-staff" aria-labelledby="add-staff-title">
                <p class="eyebrow">BUILD YOUR CREW</p><h2 id="add-staff-title">Add a team member</h2><p class="add-product-intro">Create an account for someone who works in this restaurant.</p>
                <form method="POST" action="{{ route('staff.store') }}" class="management-form">
                    @csrf
                    <label class="form-field"><span>Name</span><input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="Full name"><x-input-error :messages="$errors->get('name')" /></label>
                    <label class="form-field"><span>Email</span><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com"><x-input-error :messages="$errors->get('email')" /></label>
                    <label class="form-field"><span>Role</span><select id="role" name="role" required><option value="cashier" @selected(old('role') === 'cashier')>Cashier · Orders and handoff</option><option value="kitchen" @selected(old('role') === 'kitchen')>Kitchen · Preparation workflow</option></select><x-input-error :messages="$errors->get('role')" /></label>
                    <label class="form-field"><span>Password</span><input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Create a password"><x-input-error :messages="$errors->get('password')" /></label>
                    <label class="form-field"><span>Confirm password</span><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Enter it again"></label>
                    <button type="submit" class="checkout-submit">Create account <span aria-hidden="true">→</span></button>
                </form>
            </aside>
        </div>
        <p class="staff-permissions-note"><span aria-hidden="true">✳</span> Owners manage products and team access. Cashiers manage order handoff; kitchen staff update preparation status.</p>
    </section>
</x-app-layout>
