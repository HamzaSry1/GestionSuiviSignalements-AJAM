{{--
    Page Monitoring (réservée aux administrateurs).
    En-tête : état du module, choix de la période, actualisation automatique et bouton « Contrôle ».
    Le panneau « Contrôle » permet d'activer ou couper le module, de choisir les sections, la fréquence
    d'actualisation, la durée de conservation et les seuils de lenteur, et de vider l'historique.
--}}
<x-app-layout :title="__('Monitoring')">
    @php
        $periods = ['1h' => __('1 hour'), '24h' => __('24 hours'), '7d' => __('7 days'), '30d' => __('30 days')];
        $sectionLabels = [
            'activity' => [__('Activity'), __('Online users, pages served, sign-ins, submissions.')],
            'performance' => [__('Performance'), __('Response times, slowest pages, slow SQL queries.')],
            'errors' => [__('Errors'), __('Errors reported by the application.')],
            'security' => [__('Security'), __('Failed sign-ins, lockouts, accounts waiting.')],
            'server' => [__('Server'), __('Versions, disk, memory, database, cache, queues.')],
        ];
        $refreshLabels = [0 => __('Off'), 10 => __('10 seconds'), 30 => __('30 seconds'), 60 => __('1 minute'), 300 => __('5 minutes')];
        $shown = old('sections', array_keys(array_filter($settings->sections ?? [])));
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-3 font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Monitoring') }}
                    @if ($settings->enabled)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-800 ring-1 ring-green-600/20">
                            <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-green-600"></span></span>
                            {{ __('Recording') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-gray-300">
                            <span class="h-2 w-2 rounded-full bg-gray-400"></span>{{ __('Paused') }}
                        </span>
                    @endif
                </h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Activity, performance, errors, security and health of the server, in real time.') }}</p>
            </div>
            <nav class="inline-flex rounded-lg bg-gray-100 p-1 text-sm" aria-label="{{ __('Period') }}">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('admin.monitoring', ['period' => $key]) }}" @if ($period === $key) aria-current="page" @endif
                       @class(['rounded-md px-3 py-1.5 font-medium transition', 'bg-white text-gray-900 shadow-sm' => $period === $key, 'text-gray-500 hover:text-gray-800' => $period !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    <div class="py-8" x-data="monitoring({ seconds: {{ $settings->refresh_seconds }}, refreshedAt: @js(now()->format('H:i:s')), controls: {{ $errors->any() ? 'true' : 'false' }} })">
        <div class="max-w-7xl mx-auto px-4 space-y-6 sm:px-6 lg:px-8">
            @if (session('status') === 'monitoring-settings-saved')
                <div class="rounded-lg bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-600/20">{{ __('Monitoring settings saved.') }}</div>
            @elseif (session('status') === 'monitoring-cleared')
                <div class="rounded-lg bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-600/20">{{ __('The monitoring history was cleared.') }}</div>
            @endif
            @unless ($settings->enabled)
                <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-600/20">
                    {{ __('Recording is paused: nothing new is recorded. The figures below come from the history and from the application\'s own data.') }}
                </div>
            @endunless

            {{-- Barre d'outils : sommaire des sections, actualisation et accès au contrôle. --}}
            <div class="sticky top-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 bg-gray-100/90 px-4 py-2 backdrop-blur sm:mx-0 sm:rounded-xl sm:bg-white/90 sm:shadow-sm sm:ring-1 sm:ring-gray-100">
                <nav class="flex flex-wrap gap-1 text-sm" aria-label="{{ __('Sections') }}">
                    @foreach ($sectionLabels as $key => [$label])
                        @if ($settings->shows($key))
                            <a href="#{{ $key }}" class="rounded-md px-2.5 py-1 text-gray-600 hover:bg-gray-100 hover:text-gray-900">{{ $label }}</a>
                        @endif
                    @endforeach
                </nav>
                <div class="flex items-center gap-2 text-sm">
                    <span class="hidden text-xs text-gray-400 sm:inline">{{ __('Updated at') }} <span class="tabular-nums" x-text="refreshedAt"></span></span>
                    <button type="button" x-show="seconds > 0" x-on:click="toggle()"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 text-gray-700 hover:bg-gray-50"
                            x-bind:title="paused ? @js(__('Resume the automatic refresh')) : @js(__('Pause the automatic refresh'))">
                        <span x-show="!paused">❚❚</span><span x-show="paused" x-cloak>▶</span>
                        <span x-text="paused ? @js(__('Paused')) : @js(__('Every :seconds s', ['seconds' => $settings->refresh_seconds]))"></span>
                    </button>
                    <button type="button" x-on:click="refresh()" title="{{ __('Refresh now') }}"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50">
                        <svg class="h-4 w-4" x-bind:class="loading && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                        <span class="sr-only">{{ __('Refresh now') }}</span>
                    </button>
                    <button type="button" x-on:click="controls = true"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-gray-800 px-3 font-medium text-white hover:bg-gray-700">
                        <x-nav-icon name="settings" class="h-4 w-4" />{{ __('Controls') }}
                    </button>
                </div>
            </div>

            <div x-ref="panels">
                @include('admin.monitoring.panels')
            </div>

            {{-- Panneau latéral « Contrôle » : tous les réglages du module. --}}
            <div x-show="controls" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="monitoring-controls-title" x-on:keydown.escape.window="controls = false">
                <div class="absolute inset-0 bg-gray-900/40" x-on:click="controls = false" x-show="controls" x-transition.opacity></div>
                <aside class="absolute inset-y-0 end-0 flex w-full max-w-md flex-col bg-white shadow-xl"
                       x-show="controls" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full" x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 id="monitoring-controls-title" class="text-lg font-semibold text-gray-900">{{ __('Monitoring controls') }}</h3>
                        <button type="button" x-on:click="controls = false" class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="{{ __('Close') }}">✕</button>
                    </div>
                    <form method="POST" action="{{ route('admin.monitoring.settings', ['period' => $period]) }}" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        @method('PUT')
                        <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                            <input type="hidden" name="enabled" value="0">
                            <x-toggle name="enabled" :checked="old('enabled', $settings->enabled)" class="rounded-lg bg-gray-50 p-4 ring-1 ring-gray-100"
                                      :label="__('Record activity')" :description="__('Switch off to stop recording; the history is kept.')" />

                            <fieldset>
                                <legend class="text-sm font-semibold text-gray-900">{{ __('Sections') }}</legend>
                                <p class="text-xs text-gray-500">{{ __('A hidden section is no longer shown nor recorded.') }}</p>
                                <div class="mt-3 space-y-3">
                                    @foreach ($sectionLabels as $key => [$label, $description])
                                        <x-toggle name="sections[]" :value="$key" :checked="in_array($key, $shown, true)" :label="$label" :description="$description" />
                                    @endforeach
                                </div>
                                <x-input-error class="mt-2" :messages="$errors->get('sections.*')" />
                            </fieldset>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block text-sm">
                                    <span class="font-medium text-gray-900">{{ __('Automatic refresh') }}</span>
                                    <select name="refresh_seconds" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600 rtl:[background-position:left_0.5rem_center] rtl:pl-8 rtl:pr-3">
                                        @foreach ($refreshLabels as $seconds => $label)
                                            <option value="{{ $seconds }}" @selected((int) old('refresh_seconds', $settings->refresh_seconds) === $seconds)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('refresh_seconds')" />
                                </label>
                                <label class="block text-sm">
                                    <span class="font-medium text-gray-900">{{ __('Keep the history') }}</span>
                                    <span class="mt-1 flex items-center gap-2">
                                        <input type="number" name="retention_days" min="1" max="365" value="{{ old('retention_days', $settings->retention_days) }}" class="block w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                        <span class="text-gray-500">{{ __('days') }}</span>
                                    </span>
                                    <x-input-error class="mt-1" :messages="$errors->get('retention_days')" />
                                </label>
                                <label class="block text-sm">
                                    <span class="font-medium text-gray-900">{{ __('Slow page above') }}</span>
                                    <span class="mt-1 flex items-center gap-2">
                                        <input type="number" name="slow_request_ms" min="50" max="60000" step="50" value="{{ old('slow_request_ms', $settings->slow_request_ms) }}" class="block w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                        <span class="text-gray-500">ms</span>
                                    </span>
                                    <x-input-error class="mt-1" :messages="$errors->get('slow_request_ms')" />
                                </label>
                                <label class="block text-sm">
                                    <span class="font-medium text-gray-900">{{ __('Slow query above') }}</span>
                                    <span class="mt-1 flex items-center gap-2">
                                        <input type="number" name="slow_query_ms" min="5" max="60000" step="5" value="{{ old('slow_query_ms', $settings->slow_query_ms) }}" class="block w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                        <span class="text-gray-500">ms</span>
                                    </span>
                                    <x-input-error class="mt-1" :messages="$errors->get('slow_query_ms')" />
                                </label>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-6 py-4">
                            <button type="button" x-on:click="controls = false" class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</button>
                            <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-green-800 px-4 text-sm font-medium text-white shadow-sm hover:bg-green-900">{{ __('Save') }}</button>
                        </div>
                    </form>
                    {{-- Zone sensible : suppression de l'historique, après confirmation. --}}
                    <form method="POST" action="{{ route('admin.monitoring.clear', ['period' => $period]) }}" class="border-t border-red-100 bg-red-50/50 px-6 py-4"
                          x-data x-on:submit.prevent="appConfirm({ title: @js(__('Clear the monitoring history?')), message: @js(__('Every recorded entry will be deleted. The application\'s own data is not touched. This cannot be undone.')), confirmLabel: @js(__('Clear')) }).then((confirmed) => confirmed && $el.submit())">
                        @csrf
                        @method('DELETE')
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-xs text-red-900">{{ __('Delete every recorded entry and start again from zero.') }}</p>
                            <button type="submit" class="inline-flex h-8 shrink-0 items-center rounded-lg border border-red-200 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">{{ __('Clear the history') }}</button>
                        </div>
                    </form>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
