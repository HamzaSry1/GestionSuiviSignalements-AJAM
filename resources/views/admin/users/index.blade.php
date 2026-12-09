{{-- Page « Utilisateurs » : liste des comptes, validation des nouveaux comptes et choix de la chambre ou de la cour de chacun. --}}
<x-app-layout :title="__('Users')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Users') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Each user belongs to one regional court of accounts or one chamber.') }}</p>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                <x-organization-unit-select name="unit" :units="$units" :selected="$unitId" :placeholder="__('All units')"
                                            class="h-9 py-0 text-sm" onchange="this.form.submit()" :aria-label="__('Filter by unit')" />
                @if ($pendingCount > 0)
                    <a href="{{ route('admin.users.index', ['pending' => 1]) }}"
                       class="inline-flex h-9 items-center rounded-lg bg-red-50 px-3 text-sm font-medium text-red-800 ring-1 ring-inset ring-red-600/20 hover:bg-red-100">
                        {{ __('Waiting for approval: :count', ['count' => $pendingCount]) }}
                    </a>
                @endif
                @if ($unassignedCount > 0)
                    <a href="{{ route('admin.users.index', ['unassigned' => 1]) }}"
                       class="inline-flex h-9 items-center rounded-lg bg-amber-50 px-3 text-sm font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20 hover:bg-amber-100">
                        {{ __('Without unit: :count', ['count' => $unassignedCount]) }}
                    </a>
                @endif
            </form>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="table-stack w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Email') }}</th>
                            <th class="px-6 py-3 text-end font-medium">{{ __('Spreadsheets') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Regional court or chamber') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($users as $user)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-900">
                                    {{ $user->name }}
                                    @if ($user->is_admin)
                                        <span class="ms-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ __('Administrator') }}</span>
                                    @elseif (! $user->isApproved())
                                        <span class="ms-2 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20">{{ __('Waiting for approval') }}</span>
                                        <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="mt-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-md bg-green-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-green-800">{{ __('Approve the account') }}</button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-gray-500">{{ $user->email }}</td>
                                <td class="px-6 py-3 text-end tabular-nums">{{ $user->spreadsheets_count }}</td>
                                <td class="px-6 py-2">
                                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <x-organization-unit-select name="organization_unit_id" :units="$units" :selected="$user->organization_unit_id"
                                                                    :placeholder="__('Not assigned')" required onchange="this.form.submit()"
                                                                    :aria-label="__('Regional court or chamber of :name', ['name' => $user->name])"
                                                                    @class(['h-9 w-full py-0 text-sm sm:w-72', 'border-amber-400 bg-amber-50' => ! $user->organization_unit_id]) />
                                        <noscript><x-secondary-button type="submit">{{ __('Save') }}</x-secondary-button></noscript>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">{{ __('No user found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
