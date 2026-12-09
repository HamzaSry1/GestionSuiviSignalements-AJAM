{{-- Sections du monitoring. Cette vue est aussi renvoyée seule lors de l'actualisation automatique de la page. --}}
@php
    $number = fn (int|float|null $value): string => $value === null ? '—' : number_format($value, 0, ',', ' ');
    $card = 'rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100';
@endphp

<div class="space-y-6" data-refreshed-at="{{ now()->format('H:i:s') }}">
    @if ($sections === [])
        <div class="{{ $card }} text-center text-sm text-gray-500">{{ __('All sections are hidden. Open the controls to show them again.') }}</div>
    @endif

    {{-- Activité : qui utilise l'application, et combien. --}}
    @isset($sections['activity'])
        @php($activity = $sections['activity'])
        <section id="activity" class="{{ $card }}">
            <header class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Activity') }}</h3>
                <p class="text-sm text-gray-500">{{ __('Who uses the application, and how much.') }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                <x-monitoring.stat :label="__('Online now')" :value="$number($activity['online']->count())" :hint="__('Active in the last 5 minutes')" tone="good" />
                <x-monitoring.stat :label="__('Pages served')" :value="$number($activity['requests'])" />
                <x-monitoring.stat :label="__('Active users')" :value="$number($activity['visitors'])" />
                <x-monitoring.stat :label="__('Sign-ins')" :value="$number($activity['logins'])" />
                <x-monitoring.stat :label="__('Submissions')" :value="$number($activity['submissions'])" />
            </dl>
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <div>
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Pages served over time') }}</h4>
                    <x-monitoring.bars :points="$activity['chart']" :unit="__('pages')" />
                </div>
                <div>
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Spreadsheets submitted over time') }}</h4>
                    <x-monitoring.bars :points="$activity['submissions_chart']" :unit="__('submissions')" tone="blue" />
                </div>
            </div>
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <div>
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Online now') }}</h4>
                    <ul class="flex flex-wrap gap-2">
                        @forelse ($activity['online'] as $user)
                            <li class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1 text-sm text-green-900 ring-1 ring-green-600/20">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span>{{ $user->name }}
                            </li>
                        @empty
                            <li class="text-sm text-gray-400">{{ __('Nobody right now.') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Most active users') }}</h4>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($activity['top_users'] as $row)
                                <tr>
                                    <td class="py-1.5 text-gray-900">{{ $row->user->name }} <span class="text-gray-400">{{ $row->user->organizationUnit?->name }}</span></td>
                                    <td class="py-1.5 text-end tabular-nums text-gray-700">{{ $number($row->hits) }} {{ __('pages') }}</td>
                                    <td class="py-1.5 text-end text-xs text-gray-400">{{ $row->last_seen->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td class="py-1.5 text-gray-400">{{ __('No activity recorded over this period.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endisset

    {{-- Performance : temps de réponse des pages et requêtes SQL lentes. --}}
    @isset($sections['performance'])
        @php($performance = $sections['performance'])
        <section id="performance" class="{{ $card }}">
            <header class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Performance') }}</h3>
                <p class="text-sm text-gray-500">{{ __('A page is slow above :ms ms, a query above :query ms.', ['ms' => $performance['threshold'], 'query' => $performance['query_threshold']]) }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                <x-monitoring.stat :label="__('Average response')" :value="$number($performance['average']).' ms'" :tone="$performance['average'] >= $performance['threshold'] ? 'danger' : ($performance['average'] >= $performance['threshold'] / 2 ? 'warning' : 'good')" />
                <x-monitoring.stat :label="__('95% of pages under')" :value="$number($performance['p95']).' ms'" />
                <x-monitoring.stat :label="__('Requests')" :value="$number($performance['count'])" />
                <x-monitoring.stat :label="__('Slow pages')" :value="$number($performance['slow'])" :tone="$performance['slow'] ? 'warning' : 'default'" />
                <x-monitoring.stat :label="__('Server errors (5xx)')" :value="$number($performance['server_errors'])" :tone="$performance['server_errors'] ? 'danger' : 'default'" />
            </dl>
            <div class="mt-6">
                <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Average response time over time') }}</h4>
                <x-monitoring.bars :points="$performance['chart']" unit="ms" tone="amber" />
            </div>
            <div class="mt-6 grid gap-6 xl:grid-cols-2">
                <div class="min-w-0 overflow-x-auto">
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Slowest pages') }}</h4>
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500">
                            <tr><th class="py-1.5 text-start font-medium">{{ __('Page') }}</th><th class="py-1.5 text-end font-medium">{{ __('Hits') }}</th><th class="py-1.5 text-end font-medium">{{ __('Average') }}</th><th class="py-1.5 text-end font-medium">{{ __('Slowest') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($performance['routes'] as $route)
                                <tr>
                                    <td class="max-w-64 truncate py-1.5 font-mono text-xs text-gray-800" dir="ltr" title="{{ $route->label }}">{{ $route->label }}</td>
                                    <td class="py-1.5 text-end tabular-nums text-gray-600">{{ $number($route->hits) }}</td>
                                    <td class="py-1.5 text-end tabular-nums {{ $route->average >= $performance['threshold'] ? 'font-semibold text-red-600' : 'text-gray-900' }}">{{ $number($route->average) }} ms</td>
                                    <td class="py-1.5 text-end tabular-nums text-gray-600">{{ $number($route->slowest) }} ms</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-1.5 text-gray-400">{{ __('No page recorded over this period.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="min-w-0 overflow-x-auto">
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Slow SQL queries') }}</h4>
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500">
                            <tr><th class="py-1.5 text-start font-medium">{{ __('Query') }}</th><th class="py-1.5 text-end font-medium">{{ __('Times') }}</th><th class="py-1.5 text-end font-medium">{{ __('Slowest') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($performance['queries'] as $query)
                                <tr>
                                    <td class="max-w-72 truncate py-1.5 font-mono text-xs text-gray-800" dir="ltr" title="{{ $query->label }}">{{ $query->label }}</td>
                                    <td class="py-1.5 text-end tabular-nums text-gray-600">{{ $number($query->hits) }}</td>
                                    <td class="py-1.5 text-end tabular-nums text-gray-900">{{ $number($query->slowest) }} ms</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-1.5 text-gray-400">{{ __('No slow query over this period.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endisset

    {{-- Erreurs : exceptions signalées par l'application. --}}
    @isset($sections['errors'])
        @php($errorsSection = $sections['errors'])
        <section id="errors" class="{{ $card }}">
            <header class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Errors') }}</h3>
                <p class="text-sm text-gray-500">{{ __('Details are also written to storage/logs/laravel.log.') }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-monitoring.stat :label="__('Errors reported')" :value="$number($errorsSection['count'])" :tone="$errorsSection['count'] ? 'danger' : 'good'" />
                <x-monitoring.stat :label="__('Server errors (5xx)')" :value="$number($errorsSection['server_errors'])" :tone="$errorsSection['server_errors'] ? 'danger' : 'good'" />
                @foreach ($errorsSection['by_class']->take(2) as $class)
                    <x-monitoring.stat :label="class_basename($class->label)" :value="$number($class->hits)" tone="warning" />
                @endforeach
            </dl>
            <ul class="mt-6 divide-y divide-gray-100 [overflow-wrap:anywhere]">
                @forelse ($errorsSection['latest'] as $error)
                    <li class="py-3">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="font-mono text-sm font-semibold text-red-700" dir="ltr">{{ class_basename($error->label) }}</span>
                            <span class="text-xs text-gray-400">{{ $error->created_at->format('d/m/Y H:i:s') }}@if ($error->user) · {{ $error->user->name }}@endif</span>
                        </div>
                        <p class="mt-1 text-sm text-gray-800" dir="auto">{{ $error->details['message'] ?? '' }}</p>
                        <p class="mt-0.5 font-mono text-xs text-gray-500" dir="ltr">{{ $error->details['url'] ?? '' }} · {{ $error->details['file'] ?? '' }}</p>
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-400">{{ __('No error over this period.') }}</li>
                @endforelse
            </ul>
        </section>
    @endisset

    {{-- Sécurité : connexions refusées, blocages et comptes en attente. --}}
    @isset($sections['security'])
        @php($security = $sections['security'])
        <section id="security" class="{{ $card }}">
            <header class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Security') }}</h3>
                <p class="text-sm text-gray-500">{{ __('Refused sign-ins, lockouts after too many attempts, and accounts waiting for approval.') }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                <x-monitoring.stat :label="__('Failed sign-ins')" :value="$number($security['failed'])" :tone="$security['failed'] >= 10 ? 'danger' : ($security['failed'] ? 'warning' : 'good')" />
                <x-monitoring.stat :label="__('Account lockouts')" :value="$number($security['lockouts'])" :tone="$security['lockouts'] ? 'danger' : 'good'" />
                <x-monitoring.stat :label="__('Requests blocked (429)')" :value="$number($security['throttled'])" :tone="$security['throttled'] ? 'warning' : 'good'" />
                <x-monitoring.stat :label="__('Access refused (403)')" :value="$number($security['forbidden'])" />
                <x-monitoring.stat :label="__('Waiting for approval')" :value="$number($security['pending']->count())" :tone="$security['pending']->count() ? 'warning' : 'good'" />
            </dl>
            <div class="mt-6 grid gap-6 xl:grid-cols-3">
                <div class="min-w-0 overflow-x-auto xl:col-span-2">
                    <h4 class="mb-2 text-sm font-medium text-gray-700">{{ __('Latest failed sign-ins') }}</h4>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($security['latest'] as $attempt)
                                <tr>
                                    <td class="py-1.5 text-gray-900" dir="ltr">{{ $attempt->label ?? '—' }}</td>
                                    <td class="py-1.5 font-mono text-xs text-gray-500" dir="ltr">{{ $attempt->ip }}</td>
                                    <td class="py-1.5 text-end text-xs text-gray-400">{{ $attempt->created_at->format('d/m H:i:s') }}</td>
                                </tr>
                            @empty
                                <tr><td class="py-1.5 text-gray-400">{{ __('No failed sign-in over this period.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @if ($security['top_ips']->isNotEmpty())
                        <h4 class="mb-2 mt-5 text-sm font-medium text-gray-700">{{ __('Addresses with the most failures') }}</h4>
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($security['top_ips'] as $ip)
                                <li class="rounded-md bg-red-50 px-2.5 py-1 font-mono text-xs text-red-800 ring-1 ring-red-600/20" dir="ltr">{{ $ip->ip }} × {{ $ip->hits }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div>
                    <div class="mb-2 flex items-baseline justify-between">
                        <h4 class="text-sm font-medium text-gray-700">{{ __('Waiting for approval') }}</h4>
                        @if ($security['pending']->isNotEmpty())
                            <a href="{{ route('admin.users.index', ['pending' => 1]) }}" class="text-xs font-medium text-green-800 hover:underline">{{ __('Review') }} →</a>
                        @endif
                    </div>
                    <ul class="divide-y divide-gray-100 text-sm">
                        @forelse ($security['pending'] as $user)
                            <li class="py-1.5"><span class="text-gray-900">{{ $user->name }}</span> <span class="text-xs text-gray-400" dir="ltr">{{ $user->email }}</span></li>
                        @empty
                            <li class="py-1.5 text-gray-400">{{ __('No account waiting.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>
    @endisset

    {{-- Serveur : versions, mémoire, disque, base de données, cache et files d'attente. --}}
    @isset($sections['server'])
        @php($server = $sections['server'])
        <section id="server" class="{{ $card }}">
            <header class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Server') }}</h3>
                <p class="text-sm text-gray-500">{{ __('Server time: :time', ['time' => $server['time']->format('d/m/Y H:i:s')]) }}</p>
            </header>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-monitoring.stat :label="__('Processor load')" :value="$server['load'] ? number_format($server['load'][0], 2, ',', ' ') : '—'"
                                   :hint="$server['load'] ? __('Average over 1 minute') : __('Not available on :os', ['os' => $server['os']])" />
                <x-monitoring.stat :label="__('Disk used')" :value="$server['disk_used_percent'] === null ? '—' : $server['disk_used_percent'].' %'"
                                   :hint="$server['disk_free'] ? __(':free free of :total', ['free' => $server['disk_free'], 'total' => $server['disk_total']]) : null"
                                   :tone="($server['disk_used_percent'] ?? 0) >= 90 ? 'danger' : (($server['disk_used_percent'] ?? 0) >= 75 ? 'warning' : 'good')" />
                <x-monitoring.stat :label="__('Memory of this page')" :value="$server['memory_peak']" :hint="__('Limit: :limit', ['limit' => $server['memory_limit']])" />
                <x-monitoring.stat :label="__('Database size')" :value="$server['database_size'] ?? '—'" :hint="$server['database_driver']" />
            </dl>
            @if ($server['disk_used_percent'] !== null)
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full {{ $server['disk_used_percent'] >= 90 ? 'bg-red-500' : ($server['disk_used_percent'] >= 75 ? 'bg-amber-500' : 'bg-green-600') }}" style="width: {{ $server['disk_used_percent'] }}%"></div>
                </div>
            @endif
            <dl class="mt-6 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    __('PHP') => $server['php'],
                    __('Laravel') => $server['laravel'],
                    __('Environment') => $server['environment'],
                    __('Debug mode') => $server['debug'] ? __('On') : __('Off'),
                    __('OPcache') => $server['opcache'] ? __('On (:rate % hits)', ['rate' => $server['opcache_hit_rate']]) : __('Off'),
                    __('Cache') => $server['cache_store'],
                    __('Sessions') => $server['session_driver'],
                    __('Queue') => $server['queue'],
                    __('Jobs waiting') => $server['jobs_pending'] ?? '—',
                    __('Failed jobs') => $server['jobs_failed'] ?? '—',
                    __('Monitoring entries') => $number($server['entries']),
                    __('Oldest entry') => $server['oldest_entry'] ? \Illuminate\Support\Carbon::parse($server['oldest_entry'])->format('d/m/Y H:i') : '—',
                ] as $label => $value)
                    <div class="flex justify-between gap-4 border-b border-gray-100 py-1.5">
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd @class(['font-medium tabular-nums', 'text-red-600' => ($label === __('Debug mode') && $server['debug'] && $server['environment'] === 'production') || ($label === __('Failed jobs') && $server['jobs_failed']), 'text-gray-900' => true])>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endisset
</div>
