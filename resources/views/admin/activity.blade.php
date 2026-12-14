{{-- Page « Journal des utilisateurs » : connexions, déconnexions, tableaux créés et soumis, connexions refusées. --}}
<x-app-layout :title="__('User log')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('User log') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Sign-ins, sign-outs, spreadsheets created and submitted by each user.') }}</p>
            </div>

            <form method="GET" action="{{ route('admin.activity') }}" class="flex flex-wrap items-center gap-2">
                <select name="user" onchange="this.form.submit()" aria-label="{{ __('Filter by user') }}"
                        class="h-9 rounded-md border-gray-300 py-0 text-sm shadow-sm focus:border-green-600 focus:ring-green-600 rtl:[background-position:left_0.5rem_center] rtl:pl-8 rtl:pr-3">
                    <option value="">{{ __('All users') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected($userId === $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                <select name="action" onchange="this.form.submit()" aria-label="{{ __('Filter by action') }}"
                        class="h-9 rounded-md border-gray-300 py-0 text-sm shadow-sm focus:border-green-600 focus:ring-green-600 rtl:[background-position:left_0.5rem_center] rtl:pl-8 rtl:pr-3">
                    <option value="">{{ __('All actions') }}</option>
                    @foreach (\App\Enums\UserActivityAction::cases() as $case)
                        <option value="{{ $case->value }}" @selected($action === $case)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                <noscript><x-secondary-button type="submit">{{ __('Filter') }}</x-secondary-button></noscript>
            </form>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="table-stack w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Date') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('User') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Action') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Details') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('IP address') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-6 py-3 whitespace-nowrap tabular-nums text-gray-500" dir="ltr">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-6 py-3 text-gray-900">
                                    {{ $activity->user?->name ?? '—' }}
                                    @if ($activity->user?->organizationUnit)
                                        <span class="block text-xs text-gray-400">{{ $activity->user->organizationUnit->name }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $activity->action->tone() }}">{{ $activity->action->label() }}</span>
                                </td>
                                <td class="px-6 py-3 text-gray-700">{{ $activity->description ?? '—' }}</td>
                                <td class="px-6 py-3 font-mono text-xs text-gray-500" dir="ltr">{{ $activity->ip ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">{{ __('Nothing recorded yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $activities->links() }}</div>
        </div>
    </div>
</x-app-layout>
