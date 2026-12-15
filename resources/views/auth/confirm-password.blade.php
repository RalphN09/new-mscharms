<x-storefront.auth-card title="Confirm your password" intro="For your security, please confirm your password to continue.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-storefront.text-field name="password" type="password" label="Password" required autofocus autocomplete="current-password" />

        <button type="submit" class="btn btn-primary btn-lg w-full">Confirm</button>
    </form>
</x-storefront.auth-card>
