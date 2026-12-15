<x-storefront.auth-card title="Sign in" intro="Welcome back. Sign in to see your account and orders.">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-storefront.text-field name="email" type="email" label="Email address" :value="old('email')" required autofocus autocomplete="username" />

        <div class="flex flex-col gap-2">
            <x-storefront.text-field name="password" type="password" label="Password" required autocomplete="current-password" />
            <a href="{{ route('password.request') }}" class="link-underline self-end text-xs text-muted">Forgot your password?</a>
        </div>

        <label class="flex items-center gap-3 text-sm">
            <input type="checkbox" name="remember" value="1" class="size-4 accent-primary" @checked(old('remember'))>
            Keep me signed in
        </label>

        <button type="submit" class="btn btn-primary btn-lg w-full">Sign in</button>
    </form>

    <x-slot:footer>
        New to {{ config('app.name') }}? <a href="{{ route('register') }}" class="link-underline font-medium text-ink">Create an account</a>
    </x-slot:footer>
</x-storefront.auth-card>
