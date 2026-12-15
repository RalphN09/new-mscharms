<x-storefront.auth-card title="Reset your password" intro="Enter the email address on your account and we'll send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-storefront.text-field name="email" type="email" label="Email address" :value="old('email')" required autofocus autocomplete="username" />

        <button type="submit" class="btn btn-primary btn-lg w-full">Email reset link</button>
    </form>

    <x-slot:footer>
        Remembered it? <a href="{{ route('login') }}" class="link-underline font-medium text-ink">Back to sign in</a>
    </x-slot:footer>
</x-storefront.auth-card>
