<x-storefront.auth-card title="Create an account" intro="Save your details and keep track of your orders.">
    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-storefront.text-field name="name" label="Full name" :value="old('name')" required autofocus autocomplete="name" />
        <x-storefront.text-field name="email" type="email" label="Email address" :value="old('email')" required autocomplete="username" />
        <x-storefront.text-field name="password" type="password" label="Password" hint="At least 8 characters." required autocomplete="new-password" />
        <x-storefront.text-field name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary btn-lg w-full">Create account</button>
    </form>

    <x-slot:footer>
        Already have an account? <a href="{{ route('login') }}" class="link-underline font-medium text-ink">Sign in</a>
    </x-slot:footer>
</x-storefront.auth-card>
