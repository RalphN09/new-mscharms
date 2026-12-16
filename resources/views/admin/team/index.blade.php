@php
    use App\Enums\UserRole;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $members  main admin first
     */

    $canManage = auth()->user()->isOwner();
    $editing = (int) old('editing');
@endphp

<x-layouts.admin title="Team">
    <x-admin.page-header title="Team" intro="The people who can open this admin. The main admin was the first account created on the shop; only they can add, edit or remove admins." />

    @unless ($canManage)
        <p class="border border-line bg-canvas px-4 py-3 text-sm text-muted">
            You can see the team, but only the main admin can change it.
        </p>
    @endunless

    @if ($canManage)
        <section class="flex flex-col gap-4 border border-line bg-canvas p-5 md:p-6" aria-labelledby="add-admin-title">
            <div class="flex flex-col gap-1">
                <h2 id="add-admin-title" class="eyebrow">Add an admin</h2>
                <p class="text-sm text-muted">They must already have an account on the shop. Enter its email: the account becomes an admin and can open the admin after signing in.</p>
            </div>
            <form method="POST" action="{{ route('admin.team.store') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start" novalidate>
                @csrf
                <div class="w-full max-w-sm">
                    <x-storefront.text-field name="email" type="email" label="Account email" :value="old('editing') ? null : old('email')" autocomplete="off" placeholder="name@example.com" />
                </div>
                <button type="submit" class="btn btn-primary shrink-0 sm:mt-7">Make admin</button>
            </form>
        </section>
    @endif

    <div class="border border-line bg-canvas">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Account created</th>
                    @if ($canManage)
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    @php
                        $isOwner = $member->role === UserRole::Owner;
                        $isMe = $member->is(auth()->user());
                    @endphp
                    <tr>
                        <td data-primary class="font-medium">
                            {{ $member->name }}
                            @if ($isMe)
                                <span class="text-xs font-normal text-muted">(you)</span>
                            @endif
                        </td>
                        <td data-label="Email">{{ $member->email }}</td>
                        <td data-label="Role">
                            <span @class(['badge', 'badge-soft' => $isOwner, 'badge-muted' => ! $isOwner])>{{ $member->role->label() }}</span>
                        </td>
                        <td data-label="Account created">{{ $member->created_at?->format('M j, Y') }}</td>
                        @if ($canManage)
                            <td>
                                @if ($isOwner)
                                    <span class="text-xs text-muted">Hand over the role from another admin’s row.</span>
                                @else
                                    <div class="flex flex-col gap-3">
                                        <details class="group" @if ($editing === $member->id) open @endif>
                                            <summary class="link-underline cursor-pointer text-sm">Edit details</summary>
                                            <form method="POST" action="{{ route('admin.team.update', $member) }}" class="mt-3 flex max-w-sm flex-col gap-3" novalidate>
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="editing" value="{{ $member->id }}">
                                                @php $bag = $editing === $member->id ? $errors->team : new \Illuminate\Support\MessageBag; @endphp
                                                <div>
                                                    <label for="name-{{ $member->id }}" class="field-label">Name</label>
                                                    <input id="name-{{ $member->id }}" name="name" type="text" class="field" maxlength="255" value="{{ $editing === $member->id ? old('name') : $member->name }}" @if ($bag->has('name')) aria-invalid="true" @endif>
                                                    @if ($bag->has('name'))
                                                        <p class="field-error">{{ $bag->first('name') }}</p>
                                                    @endif
                                                </div>
                                                <div>
                                                    <label for="email-{{ $member->id }}" class="field-label">Email</label>
                                                    <input id="email-{{ $member->id }}" name="email" type="email" class="field" maxlength="255" value="{{ $editing === $member->id ? old('email') : $member->email }}" @if ($bag->has('email')) aria-invalid="true" @endif>
                                                    @if ($bag->has('email'))
                                                        <p class="field-error">{{ $bag->first('email') }}</p>
                                                    @endif
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm self-start">Save</button>
                                            </form>
                                        </details>

                                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                                            <form method="POST" action="{{ route('admin.team.transfer', $member) }}" data-confirm="Make {{ $member->name }} the main admin? You will stay an admin but can no longer manage the team.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="link-underline">Make main admin</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.team.demote', $member) }}" data-confirm="Remove {{ $member->name }}’s admin rights? Their account becomes a customer account.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="link-underline">Remove admin rights</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.team.destroy', $member) }}" data-confirm="Delete {{ $member->name }}’s account for good? Their orders are kept. This can’t be undone.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="link-underline text-sale">Delete account</button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="text-xs text-muted">Lost access to the main admin account? From the server, run <code>php artisan app:make-owner email@example.com</code>.</p>
</x-layouts.admin>
