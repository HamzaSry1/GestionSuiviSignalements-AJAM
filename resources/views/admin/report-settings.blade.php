<x-app-layout :title="__('Settings')">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Settings') }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ __('How the statistics are displayed and what their PDF export contains.') }}</p>
    </x-slot>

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
        $exported = old('sections', array_keys(array_filter($settings->sections ?? [])));
        $palette = old('palette', $settings->palette);
    @endphp

    <div class="py-10">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @csrf
            @method('PUT')

            @if (session('status') === 'report-settings-saved')
                <div class="rounded-lg bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-600/20">{{ __('Settings saved.') }}</div>
            @endif

            {{-- Text printed at the top of the PDF. --}}
            <section class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('PDF heading') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('Printed under the logo and the name of the application, with the chosen year and the date of the export.') }}</p>
                </div>
                <div>
                    <x-input-label for="title" :value="__('Title')" />
                    <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $settings->title)" :placeholder="__('Report statistics')" maxlength="255" />
                    <x-input-error class="mt-2" :messages="$errors->get('title')" />
                </div>
                <div>
                    <x-input-label for="description" :value="__('Description')" />
                    <textarea id="description" name="description" rows="3" maxlength="2000"
                              placeholder="{{ __('Breakdown of the reports submitted by the chambers and the regional courts of accounts, and of the outcome proposed for them.') }}"
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600 text-sm">{{ old('description', $settings->description) }}</textarea>
                    <x-input-error class="mt-2" :messages="$errors->get('description')" />
                </div>
            </section>

            {{-- Colours of the charts. --}}
            <section class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('Colours') }}</h3>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (\App\Models\ReportSetting::PALETTES as $key => $colors)
                        <label class="flex cursor-pointer flex-col gap-2 rounded-lg border p-3 has-[:checked]:border-green-700 has-[:checked]:ring-1 has-[:checked]:ring-green-700">
                            <span class="flex items-center gap-2 text-sm font-medium text-gray-800">
                                <input type="radio" name="palette" value="{{ $key }}" @checked($palette === $key) class="text-green-700 focus:ring-green-600">
                                {{ $paletteLabels[$key] }}
                            </span>
                            <span class="flex" aria-hidden="true">
                                @foreach (array_slice($colors, 0, 10) as $color)
                                    <span class="h-5 flex-1 first:rounded-s last:rounded-e" style="background: {{ $color }}"></span>
                                @endforeach
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('palette')" />

                <div class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
                    <label for="outcome_color" class="text-sm font-medium text-gray-800">{{ __('Colour of the outcome totals charts') }}</label>
                    <input id="outcome_color" type="color" name="outcome_color" value="{{ old('outcome_color', $settings->outcome_color ?? '#9b1c1c') }}"
                           class="h-9 w-14 cursor-pointer rounded border border-gray-300 bg-white p-1">
                    <x-input-error :messages="$errors->get('outcome_color')" />
                </div>
            </section>

            {{-- What goes into the PDF, and the chart of each block. --}}
            <section class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Content and charts') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('Tick the blocks to include in the PDF export; the chart type applies to the page and to the PDF.') }}</p>
                </div>
                <ul class="divide-y divide-gray-100">
                    @foreach (\App\Models\ReportSetting::SECTIONS as $section => $kind)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <label class="flex items-center gap-3 text-sm text-gray-800">
                                <input type="checkbox" name="sections[]" value="{{ $section }}" @checked(in_array($section, $exported, true))
                                       class="rounded border-gray-300 text-green-700 focus:ring-green-600">
                                {{ $sectionLabels[$section] }}
                            </label>
                            @if ($kind)
                                <label class="flex items-center gap-2 text-sm text-gray-600">
                                    {{ __('Chart type') }}
                                    <select name="chart_types[{{ $section }}]"
                                            class="rounded-md border-gray-300 py-1.5 pl-3 pr-8 rtl:pl-8 rtl:pr-3 rtl:[background-position:left_0.5rem_center] text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                        @foreach (\App\Models\ReportSetting::CHART_TYPES[$kind] as $type)
                                            <option value="{{ $type }}" @selected(old("chart_types.$section", $settings->chartType($section)) === $type)>{{ $typeLabels[$type] }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                            @isset(\App\Models\ReportSetting::CHART_TITLES[$section])
                                <div class="grid w-full gap-3 sm:grid-cols-2 ps-7">
                                    @foreach (['fr' => __('Chart title (French)'), 'ar' => __('Chart title (Arabic)')] as $locale => $label)
                                        <label class="block text-xs text-gray-500">
                                            {{ $label }}
                                            <input type="text" name="chart_titles[{{ $section }}][{{ $locale }}]" maxlength="255" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
                                                   value="{{ old("chart_titles.$section.$locale", $settings->chart_titles[$section][$locale] ?? '') }}"
                                                   placeholder="{{ __(\App\Models\ReportSetting::CHART_TITLES[$section], [], $locale) }}"
                                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                                        </label>
                                    @endforeach
                                </div>
                            @endisset
                        </li>
                    @endforeach
                </ul>
                <x-input-error :messages="$errors->get('chart_types.*')" />
            </section>

            <div class="flex items-center justify-end gap-4">
                <a href="{{ route('admin.reports') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('View the statistics') }}</a>
                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
