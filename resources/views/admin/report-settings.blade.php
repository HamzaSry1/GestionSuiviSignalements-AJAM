{{--
    Page Paramétrage : apparence des statistiques et contenu de leur export PDF.
    Disposition : à gauche, le sommaire et un aperçu en direct du PDF ; à droite, les réglages par carte
    (en-tête du PDF, couleurs, contenu et graphiques). Les noms des champs sont ceux attendus par
    UpdateReportSettingRequest ; l'interactivité est gérée par resources/js/report-settings.js.
--}}
<x-app-layout :title="__('Settings')">
    @php
        $sectionLabels = [
            'kpis' => __('Key figures (totals)'),
            'share-chamber' => __('Breakdown of reports by chamber'),
            'share-regional_court' => __('Breakdown of reports by regional court'),
            'outcomes-chamber' => __('Proposed outcomes by chamber'),
            'outcomes-regional_court' => __('Proposed outcomes by regional court'),
        ];
        $paletteLabels = [
            'institutional' => __('Institutional'),
            'vivid' => __('Vivid'),
            'accessible' => __('Colour-blind friendly'),
            'pastel' => __('Pastel'),
            'earth' => __('Earth tones'),
            'greens' => __('Shades of green'),
        ];
        $typeLabels = [
            'pie' => __('Pie chart'), 'donut' => __('Donut chart'), 'bar' => __('Column chart'), 'hbar' => __('Horizontal bars'),
            'totals' => __('Totals by outcome, with data table'), 'grouped' => __('Grouped columns'), 'stacked' => __('Stacked columns'), 'hstacked' => __('Stacked horizontal bars'), 'line' => __('Line chart'),
        ];
        $allSections = \App\Models\ReportSetting::SECTIONS;
        $chartTitles = \App\Models\ReportSetting::CHART_TITLES;
        $defaults = \App\Models\ReportSetting::defaults();

        // Valeurs de départ du formulaire (après une erreur de validation : ce qui avait été saisi).
        $values = [
            'title' => old('title', $settings->title) ?? '',
            'description' => old('description', $settings->description) ?? '',
            'palette' => old('palette', $settings->palette),
            'outcomeColor' => old('outcome_color', $settings->outcome_color ?? $defaults['outcome_color']),
            'sections' => array_values(old('sections', array_keys(array_filter($settings->sections ?? [])))),
            'chartTypes' => collect(array_filter($allSections))->mapWithKeys(fn ($kind, $section) => [$section => old("chart_types.$section", $settings->chartType($section))])->all(),
        ];
        // Valeurs d'origine, remises par le bouton « Rétablir les valeurs par défaut ».
        $defaultValues = [
            'title' => '', 'description' => '', 'palette' => $defaults['palette'], 'outcomeColor' => $defaults['outcome_color'],
            'sections' => array_keys($allSections), 'chartTypes' => $defaults['chart_types'],
        ];
        $card = 'scroll-mt-24 rounded-xl bg-white shadow-sm ring-1 ring-gray-100';
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Settings') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('How the statistics are displayed and what their PDF export contains.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('admin.reports') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 font-medium text-gray-700 hover:bg-gray-50">
                    <x-nav-icon name="statistics" class="h-4 w-4" />{{ __('View the statistics') }}
                </a>
                <a href="{{ route('admin.reports.print') }}" target="_blank" rel="noopener" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    {{ __('Open the PDF preview') }}
                </a>
            </div>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="py-8"
          x-data="reportSettings({ values: @js($values), defaults: @js($defaultValues), palettes: @js(\App\Models\ReportSetting::PALETTES), sectionKeys: @js($allSections) })"
          x-on:input="dirty = true" x-on:change="dirty = true" x-on:submit="saving = true">
        @csrf
        @method('PUT')

        <div class="max-w-7xl mx-auto px-4 grid gap-6 sm:px-6 lg:grid-cols-12 lg:px-8">
            {{-- Colonne de gauche : sommaire et aperçu en direct, qui restent visibles en faisant défiler. Sur téléphone et tablette, l'aperçu passe sous le formulaire et le sommaire est masqué. --}}
            <aside class="order-last lg:order-none lg:col-span-4 xl:col-span-3">
                <div class="space-y-4 lg:sticky lg:top-6">
                    <nav class="hidden rounded-xl bg-white p-2 text-sm shadow-sm ring-1 ring-gray-100 lg:block" aria-label="{{ __('Sections') }}">
                        @foreach (['heading' => __('PDF heading'), 'colours' => __('Colours'), 'content' => __('Content and charts')] as $anchor => $label)
                            <a href="#{{ $anchor }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-gray-700 hover:bg-gray-50 hover:text-gray-900">
                                {{ $label }}
                                @if ($anchor === 'content')
                                    <span class="rounded-full bg-gray-100 px-2 text-xs tabular-nums text-gray-600" x-text="`${sections.length} / {{ count($allSections) }}`"></span>
                                @endif
                            </a>
                        @endforeach
                    </nav>

                    {{-- Aperçu en direct de l'en-tête, des couleurs et du contenu du PDF. --}}
                    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                        <p class="border-b border-gray-100 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Live preview') }}</p>
                        <div class="p-4">
                            <div class="rounded-lg p-4 text-white" style="background: linear-gradient(135deg, #123a26 0%, #1f5135 55%, #2f6f4a 100%)">
                                <div class="flex items-center gap-3">
                                    <span class="h-9 w-9 shrink-0 rounded-full bg-white p-0.5"><x-application-logo class="h-full w-full" /></span>
                                    <span class="text-[10px] uppercase tracking-wide text-white/70">{{ __(config('app.name')) }}</span>
                                </div>
                                <p class="mt-3 break-words text-sm font-semibold leading-snug" x-text="title || @js(__('Report statistics'))"></p>
                                <p class="mt-1 line-clamp-3 break-words text-[11px] leading-relaxed text-white/80" x-text="description || @js(__('Breakdown of the reports submitted by the chambers and the regional courts of accounts, and of the outcome proposed for them.'))"></p>
                            </div>
                            <div class="mt-4 flex items-center gap-4" aria-hidden="true">
                                <span class="block h-16 w-16 shrink-0 rounded-full p-[18px]" x-bind:style="`background: ${donut}`">
                                    <span class="block h-7 w-7 rounded-full bg-white"></span>
                                </span>
                                <span class="flex h-16 flex-1 items-end gap-1.5">
                                    @foreach ([55, 85, 40, 100, 65, 30] as $height)
                                        <span class="flex-1 rounded-t" x-bind:style="`height: {{ $height }}%; background: ${outcomeColor}`"></span>
                                    @endforeach
                                </span>
                            </div>
                            <ul class="mt-4 space-y-1 text-xs">
                                @foreach ($sectionLabels as $section => $label)
                                    <li class="flex items-center gap-2" x-bind:class="sections.includes(@js($section)) ? 'text-gray-800' : 'text-gray-400 line-through'">
                                        <span class="flex h-4 w-4 items-center justify-center rounded-full text-[10px]"
                                              x-bind:class="sections.includes(@js($section)) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-400'"
                                              x-text="sections.includes(@js($section)) ? '✓' : '–'"></span>
                                        {{ $label }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <button type="button" x-on:click="resetToDefaults()" class="w-full rounded-lg px-3 py-2 text-sm text-gray-500 hover:bg-white hover:text-gray-800">
                        ↺ {{ __('Restore the default values') }}
                    </button>
                </div>
            </aside>

            <div class="space-y-6 lg:col-span-8 xl:col-span-9">
                @if (session('status') === 'report-settings-saved')
                    <div class="rounded-lg bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-600/20">✓ {{ __('Settings saved.') }}</div>
                @endif
                @if ($errors->any())
                    <div class="rounded-lg bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-600/20">{{ __('Some values are not valid: check the fields marked in red.') }}</div>
                @endif

                {{-- 1. Texte imprimé en haut du PDF. --}}
                <section id="heading" class="{{ $card }}">
                    <header class="flex items-start gap-3 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-green-50 text-sm font-semibold text-green-800">1</span>
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ __('PDF heading') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('Printed under the logo and the name of the application, with the chosen year and the date of the export.') }}</p>
                        </div>
                    </header>
                    <div class="space-y-4 p-6">
                        <div>
                            <div class="flex items-baseline justify-between">
                                <x-input-label for="title" :value="__('Title')" />
                                <span class="text-xs tabular-nums text-gray-400" x-text="`${title.length} / 255`"></span>
                            </div>
                            <x-text-input id="title" name="title" class="mt-1 block w-full" x-model="title" :placeholder="__('Report statistics')" maxlength="255" />
                            <x-input-error class="mt-2" :messages="$errors->get('title')" />
                        </div>
                        <div>
                            <div class="flex items-baseline justify-between">
                                <x-input-label for="description" :value="__('Description')" />
                                <span class="text-xs tabular-nums text-gray-400" x-text="`${description.length} / 2000`"></span>
                            </div>
                            <textarea id="description" name="description" rows="3" maxlength="2000" x-model="description"
                                      placeholder="{{ __('Breakdown of the reports submitted by the chambers and the regional courts of accounts, and of the outcome proposed for them.') }}"
                                      class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600"></textarea>
                            <p class="mt-1 text-xs text-gray-400">{{ __('Leave empty to use the default text, translated into the language of the export.') }}</p>
                            <x-input-error class="mt-2" :messages="$errors->get('description')" />
                        </div>
                    </div>
                </section>

                {{-- 2. Couleurs des graphiques. --}}
                <section id="colours" class="{{ $card }}">
                    <header class="flex items-start gap-3 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-green-50 text-sm font-semibold text-green-800">2</span>
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ __('Colours') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('The palette colours the breakdown charts, on the page and in the PDF.') }}</p>
                        </div>
                    </header>
                    <div class="space-y-6 p-6">
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach (\App\Models\ReportSetting::PALETTES as $key => $colors)
                                <label class="flex cursor-pointer flex-col gap-3 rounded-xl border border-gray-200 p-4 transition hover:border-gray-300 has-[:checked]:border-green-700 has-[:checked]:bg-green-50/40 has-[:checked]:ring-1 has-[:checked]:ring-green-700">
                                    <span class="flex items-center justify-between text-sm font-medium text-gray-800">
                                        {{ $paletteLabels[$key] }}
                                        <input type="radio" name="palette" value="{{ $key }}" x-model="palette" @checked($values['palette'] === $key) class="text-green-700 focus:ring-green-600">
                                    </span>
                                    <span class="flex overflow-hidden rounded-md" aria-hidden="true">
                                        @foreach (array_slice($colors, 0, 8) as $color)
                                            <span class="h-7 flex-1" style="background: {{ $color }}"></span>
                                        @endforeach
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('palette')" />

                        <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-100">
                            <p class="text-sm font-medium text-gray-900">{{ __('Colour of the outcome totals charts') }}</p>
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <input id="outcome_color" type="color" name="outcome_color" x-model="outcomeColor" value="{{ $values['outcomeColor'] }}"
                                       class="h-10 w-14 cursor-pointer rounded-lg border border-gray-300 bg-white p-1">
                                <input type="text" x-bind:value="outcomeColor" x-on:input="/^#[0-9a-fA-F]{6}$/.test($event.target.value) && (outcomeColor = $event.target.value.toLowerCase())" maxlength="7" dir="ltr" aria-label="{{ __('Hexadecimal code') }}"
                                       class="w-28 rounded-md border-gray-300 font-mono text-sm uppercase shadow-sm focus:border-green-600 focus:ring-green-600">
                                <span class="flex flex-wrap gap-1.5">
                                    @foreach (['#9b1c1c', '#1f5135', '#1d4ed8', '#b45309', '#6d28d9', '#0f766e', '#374151'] as $swatch)
                                        <button type="button" x-on:click="outcomeColor = @js($swatch); dirty = true" title="{{ $swatch }}"
                                                class="h-7 w-7 rounded-full ring-2 ring-offset-2 transition hover:scale-110"
                                                x-bind:class="outcomeColor.toLowerCase() === @js($swatch) ? 'ring-gray-900' : 'ring-transparent'"
                                                style="background: {{ $swatch }}"><span class="sr-only">{{ $swatch }}</span></button>
                                    @endforeach
                                </span>
                            </div>
                            <x-input-error class="mt-2" :messages="$errors->get('outcome_color')" />
                        </div>
                    </div>
                </section>

                {{-- 3. Blocs exportés dans le PDF, type et titre de chaque graphique. --}}
                <section id="content" class="{{ $card }}">
                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-6 py-4">
                        <div class="flex items-start gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-green-50 text-sm font-semibold text-green-800">3</span>
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">{{ __('Content and charts') }}</h3>
                                <p class="text-sm text-gray-500">{{ __('Switch on the blocks to include in the PDF export; the chart type applies to the page and to the PDF.') }}</p>
                            </div>
                        </div>
                        <div class="flex gap-2 text-xs">
                            <button type="button" x-on:click="toggleAllSections(true)" class="rounded-md border border-gray-200 px-2.5 py-1 text-gray-600 hover:bg-gray-50">{{ __('Include all') }}</button>
                            <button type="button" x-on:click="toggleAllSections(false)" class="rounded-md border border-gray-200 px-2.5 py-1 text-gray-600 hover:bg-gray-50">{{ __('Exclude all') }}</button>
                        </div>
                    </header>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($allSections as $section => $kind)
                            @php($titleErrors = $errors->has('chart_titles.'.$section.'.*'))
                            <li class="p-6 transition" x-data="{ expanded: @js($titleErrors) }" x-bind:class="sections.includes(@js($section)) ? '' : 'bg-gray-50/70'">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <label class="relative inline-flex shrink-0 cursor-pointer">
                                            <input type="checkbox" name="sections[]" value="{{ $section }}" x-model="sections" @checked(in_array($section, $values['sections'], true)) class="peer sr-only">
                                            <span class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-green-700 peer-focus-visible:ring-2 peer-focus-visible:ring-green-600 peer-focus-visible:ring-offset-2"></span>
                                            <span class="absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                                            <span class="sr-only">{{ __('Include in the PDF') }} : {{ $sectionLabels[$section] }}</span>
                                        </label>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">{{ $sectionLabels[$section] }}</p>
                                            <p class="text-xs" x-bind:class="sections.includes(@js($section)) ? 'text-green-700' : 'text-gray-400'"
                                               x-text="sections.includes(@js($section)) ? @js(__('Included in the PDF')) : @js(__('Not exported'))"></p>
                                        </div>
                                    </div>
                                    @isset($chartTitles[$section])
                                        <button type="button" x-on:click="expanded = ! expanded" class="inline-flex items-center gap-1 text-xs font-medium text-gray-600 hover:text-gray-900" x-bind:aria-expanded="expanded">
                                            {{ __('Chart titles') }}
                                            <svg class="h-4 w-4 transition" x-bind:class="expanded && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                                        </button>
                                    @endisset
                                </div>

                                @if ($kind)
                                    <fieldset class="mt-4">
                                        <legend class="sr-only">{{ __('Chart type') }}</legend>
                                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
                                            @foreach (\App\Models\ReportSetting::CHART_TYPES[$kind] as $type)
                                                <label class="flex cursor-pointer flex-col items-center gap-1.5 rounded-lg border border-gray-200 bg-white p-3 text-center text-xs text-gray-600 transition hover:border-gray-300 has-[:checked]:border-green-700 has-[:checked]:text-green-900 has-[:checked]:ring-1 has-[:checked]:ring-green-700">
                                                    <input type="radio" name="chart_types[{{ $section }}]" value="{{ $type }}" x-model="chartTypes[@js($section)]" @checked($values['chartTypes'][$section] === $type) class="sr-only">
                                                    <span class="text-gray-400" x-bind:style="chartTypes[@js($section)] === @js($type) ? `color: ${outcomeColor}` : ''">
                                                        <x-chart-type-icon :type="$type" />
                                                    </span>
                                                    <span class="leading-tight">{{ $typeLabels[$type] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif

                                @isset($chartTitles[$section])
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2" x-show="expanded" @unless ($titleErrors) x-cloak @endunless>
                                        @foreach (['fr' => __('Chart title (French)'), 'ar' => __('Chart title (Arabic)')] as $locale => $label)
                                            <label class="block text-xs text-gray-500">
                                                {{ $label }}
                                                <input type="text" name="chart_titles[{{ $section }}][{{ $locale }}]" maxlength="255" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
                                                       value="{{ old('chart_titles.'.$section.'.'.$locale, $settings->chart_titles[$section][$locale] ?? '') }}"
                                                       placeholder="{{ __($chartTitles[$section], [], $locale) }}"
                                                       class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                                <x-input-error class="mt-1" :messages="$errors->get('chart_titles.'.$section.'.'.$locale)" />
                                            </label>
                                        @endforeach
                                    </div>
                                @endisset
                            </li>
                        @endforeach
                    </ul>
                    <x-input-error class="px-6 pb-4" :messages="$errors->get('chart_types.*')" />
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-green-800 px-5 text-sm font-medium text-white shadow-sm hover:bg-green-900">{{ __('Save') }}</button>
                </div>
            </div>
        </div>

        {{-- Barre flottante qui apparaît dès qu'un réglage a changé et n'est pas encore enregistré. --}}
        <div x-show="dirty" x-cloak x-transition.opacity.duration.200ms class="fixed inset-x-0 bottom-4 z-40 flex justify-center px-4">
            <div class="flex w-full max-w-xl items-center justify-between gap-4 rounded-xl bg-gray-900 px-5 py-3 text-sm text-white shadow-2xl">
                <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-amber-400"></span>{{ __('Unsaved changes') }}</span>
                <span class="flex gap-2">
                    <a href="{{ route('admin.settings.edit') }}" x-on:click="dirty = false" class="inline-flex h-8 items-center rounded-lg px-3 text-gray-300 hover:bg-white/10 hover:text-white">{{ __('Discard') }}</a>
                    <button type="submit" class="inline-flex h-8 items-center rounded-lg bg-white px-3 font-medium text-gray-900 hover:bg-gray-100">{{ __('Save') }}</button>
                </span>
            </div>
        </div>
    </form>
</x-app-layout>
