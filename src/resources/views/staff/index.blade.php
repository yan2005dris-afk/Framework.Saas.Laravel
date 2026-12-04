<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Staff') }} — {{ $tenant->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))<div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
            <div class="rounded bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold">{{ __('Add staff member') }}</h3>
                <form method="POST" action="{{ route('staff.store') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <div><x-input-label for="name" :value="__('Name')"/><x-text-input id="name" name="name" class="mt-1 block w-full" required maxlength="255" :value="old('name')"/><x-input-error :messages="$errors->get('name')" class="mt-2"/></div>
                    <div><x-input-label for="email" :value="__('Email')"/><x-text-input id="email" name="email" type="email" class="mt-1 block w-full" required :value="old('email')"/><x-input-error :messages="$errors->get('email')" class="mt-2"/></div>
                    <div><x-input-label for="role" :value="__('Role')"/><select id="role" name="role" required class="mt-1 block w-full rounded-md border-gray-300"><option value="cashier">{{ __('Cashier') }}</option><option value="kitchen">{{ __('Kitchen') }}</option></select><x-input-error :messages="$errors->get('role')" class="mt-2"/></div>
                    <div><x-input-label for="password" :value="__('Password')"/><x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required/><x-input-error :messages="$errors->get('password')" class="mt-2"/></div>
                    <div><x-input-label for="password_confirmation" :value="__('Confirm password')"/><x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required/></div>
                    <div><x-primary-button>{{ __('Create staff account') }}</x-primary-button></div>
                </form>
            </div>

            <div class="rounded bg-white p-6 shadow">
                <h3 class="mb-4 text-lg font-semibold">{{ __('Staff members') }}</h3>
                <ul class="space-y-2">
                    @foreach ($staff as $member)
                        <li>{{ $member->name }} — {{ $member->email }} ({{ $member->role }})</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>