@php
    /** @var \Illuminate\Http\Request $request */
@endphp

<x-storefront.auth-card title="Choose a new password" intro="Pick a new password for your account.">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-storefront.text-field name="email" type="email" label="Email address" :value="old('email', $request->query('email'))" required autocomplete="username" />
        <x-storefront.text-field name="password" type="password" label="New password" hint="At least 8 characters." required autofocus autocomplete="new-password" />
        <x-storefront.text-field name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary btn-lg w-full">Reset password</button>
    </form>
</x-storefront.auth-card>
