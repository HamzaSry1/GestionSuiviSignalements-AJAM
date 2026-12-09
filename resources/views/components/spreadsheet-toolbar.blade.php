{{-- Excel-like formatting ribbon. Buttons only carry data-cmd attributes: resources/js/spreadsheet.js runs them. --}}
@php
    $colors = [
        'red' => '#dc2626', 'orange' => '#ea580c', 'yellow' => '#ca8a04', 'green' => '#15803d',
        'blue' => '#1d4ed8', 'purple' => '#7e22ce', 'gray' => '#4b5563',
    ];
    $fills = [
        'red' => '#fee2e2', 'orange' => '#ffedd5', 'yellow' => '#fef9c3', 'green' => '#dcfce7',
        'blue' => '#dbeafe', 'purple' => '#f3e8ff', 'gray' => '#e5e7eb',
    ];
    $divider = '<span class="mx-1 h-5 w-px shrink-0 bg-gray-200" aria-hidden="true"></span>';
    $select = 'h-8 shrink-0 rounded-md border-gray-200 py-0 pl-2 pr-7 rtl:pl-7 rtl:pr-2 rtl:[background-position:left_0.5rem_center] text-sm text-gray-700 shadow-none focus:border-green-600 focus:ring-green-600';
    $menuItem = 'flex w-full items-center gap-3 px-3 py-1.5 text-start text-sm text-gray-700 hover:bg-gray-50';
@endphp

<div id="spreadsheet-toolbar" role="toolbar" aria-label="{{ __('Formatting') }}"
     {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-0.5 rounded-t-xl border-b border-gray-100 bg-gray-50/70 px-2 py-1.5']) }}>

    <x-toolbar-button cmd="undo" :label="__('Undo').' (Ctrl+Z)'">
        <svg class="h-4 w-4 rtl:-scale-x-100" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4 3 8l4 4" /><path d="M3 8h9a5 5 0 0 1 0 10H9" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="redo" :label="__('Redo').' (Ctrl+Y)'">
        <svg class="h-4 w-4 rtl:-scale-x-100" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m13 4 4 4-4 4" /><path d="M17 8H8a5 5 0 0 0 0 10h3" /></svg>
    </x-toolbar-button>

    {!! $divider !!}

    <button type="button" id="import-button" title="{{ __('Import an Excel or CSV file (or drop it on the grid)') }}"
            class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md px-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3v10m-4-4 4 4 4-4" /><path d="M3.5 13.5v1.75c0 .97.78 1.75 1.75 1.75h9.5c.97 0 1.75-.78 1.75-1.75V13.5" /></svg>
        {{ __('Import') }}
    </button>
    <input type="file" id="import-input" class="hidden" accept=".xlsx,.xlsm,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" />

    {!! $divider !!}

    <select data-cmd="size" class="{{ $select }} w-28" title="{{ __('Font size') }}" aria-label="{{ __('Font size') }}">
        <option value="ht-fs-sm">{{ __('Small') }}</option>
        <option value="" selected>{{ __('Normal') }}</option>
        <option value="ht-fs-lg">{{ __('Large') }}</option>
        <option value="ht-fs-xl">{{ __('Extra large') }}</option>
    </select>

    {!! $divider !!}

    <x-toolbar-button cmd="toggle" value="ht-bold" toggles="ht-bold" :label="__('Bold').' (Ctrl+B)'"><span class="text-sm font-bold">B</span></x-toolbar-button>
    <x-toolbar-button cmd="toggle" value="ht-italic" toggles="ht-italic" :label="__('Italic').' (Ctrl+I)'"><span class="font-serif text-sm italic">I</span></x-toolbar-button>
    <x-toolbar-button cmd="toggle" value="ht-underline" toggles="ht-underline" :label="__('Underline').' (Ctrl+U)'"><span class="text-sm underline underline-offset-2">U</span></x-toolbar-button>
    <x-toolbar-button cmd="toggle" value="ht-strike" toggles="ht-strike" :label="__('Strikethrough')"><span class="text-sm line-through">S</span></x-toolbar-button>

    {{-- Text colour --}}
    <x-dropdown align="left" width="w-auto" contentClasses="p-2 bg-white">
        <x-slot name="trigger">
            <button type="button" title="{{ __('Text color') }}" aria-label="{{ __('Text color') }}"
                    class="inline-flex h-8 shrink-0 flex-col items-center justify-center rounded-md px-1.5 text-gray-700 hover:bg-gray-100">
                <span class="text-sm font-semibold leading-none">A</span>
                <span class="mt-0.5 h-1 w-4 rounded-sm bg-red-600"></span>
            </button>
        </x-slot>
        <x-slot name="content">
            <div class="flex items-center gap-1.5">
                @foreach ($colors as $name => $hex)
                    <button type="button" data-cmd="color" data-value="ht-color-{{ $name }}" title="{{ __(ucfirst($name)) }}" aria-label="{{ __(ucfirst($name)) }}"
                            class="h-6 w-6 rounded-full ring-1 ring-black/10 hover:scale-110" style="background-color: {{ $hex }}"></button>
                @endforeach
                <button type="button" data-cmd="color" data-value="" title="{{ __('Automatic') }}" aria-label="{{ __('Automatic') }}"
                        class="h-6 w-6 rounded-full bg-white text-xs text-gray-500 ring-1 ring-gray-300 hover:scale-110">✕</button>
            </div>
        </x-slot>
    </x-dropdown>

    {{-- Fill colour --}}
    <x-dropdown align="left" width="w-auto" contentClasses="p-2 bg-white">
        <x-slot name="trigger">
            <button type="button" title="{{ __('Fill color') }}" aria-label="{{ __('Fill color') }}"
                    class="inline-flex h-8 shrink-0 flex-col items-center justify-center rounded-md px-1.5 text-gray-700 hover:bg-gray-100">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="m4 9 6-6 6 6-6 6-6-6Z" /><path d="M4 9h12" /><path d="M17 13s1.5 1.8 1.5 2.8a1.5 1.5 0 0 1-3 0C15.5 14.8 17 13 17 13Z" /></svg>
                <span class="mt-0.5 h-1 w-4 rounded-sm bg-yellow-300"></span>
            </button>
        </x-slot>
        <x-slot name="content">
            <div class="flex items-center gap-1.5">
                @foreach ($fills as $name => $hex)
                    <button type="button" data-cmd="fill" data-value="ht-fill-{{ $name }}" title="{{ __(ucfirst($name)) }}" aria-label="{{ __(ucfirst($name)) }}"
                            class="h-6 w-6 rounded-md ring-1 ring-black/10 hover:scale-110" style="background-color: {{ $hex }}"></button>
                @endforeach
                <button type="button" data-cmd="fill" data-value="" title="{{ __('No fill') }}" aria-label="{{ __('No fill') }}"
                        class="h-6 w-6 rounded-md bg-white text-xs text-gray-500 ring-1 ring-gray-300 hover:scale-110">✕</button>
            </div>
        </x-slot>
    </x-dropdown>

    {!! $divider !!}

    <x-toolbar-button cmd="align" value="htLeft" toggles="htLeft" :label="__('Align left')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><rect x="3" y="4" width="14" height="1.6" rx=".8" /><rect x="3" y="8" width="9" height="1.6" rx=".8" /><rect x="3" y="12" width="14" height="1.6" rx=".8" /><rect x="3" y="16" width="9" height="1.6" rx=".8" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="align" value="htCenter" toggles="htCenter" :label="__('Center')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><rect x="3" y="4" width="14" height="1.6" rx=".8" /><rect x="5.5" y="8" width="9" height="1.6" rx=".8" /><rect x="3" y="12" width="14" height="1.6" rx=".8" /><rect x="5.5" y="16" width="9" height="1.6" rx=".8" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="align" value="htRight" toggles="htRight" :label="__('Align right')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><rect x="3" y="4" width="14" height="1.6" rx=".8" /><rect x="8" y="8" width="9" height="1.6" rx=".8" /><rect x="3" y="12" width="14" height="1.6" rx=".8" /><rect x="8" y="16" width="9" height="1.6" rx=".8" /></svg>
    </x-toolbar-button>

    <x-toolbar-button cmd="valign" value="htTop" toggles="htTop" :label="__('Align top')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 3.5h14" /><path d="M10 7v10" /><path d="m7 10 3-3 3 3" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="valign" value="htMiddle" toggles="htMiddle" :label="__('Align middle')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 10h14" /><path d="M10 2v5m-2.5-2.5L10 7l2.5-2.5" /><path d="M10 18v-5m-2.5 2.5L10 13l2.5 2.5" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="valign" value="htBottom" toggles="htBottom" :label="__('Align bottom')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 16.5h14" /><path d="M10 3v10" /><path d="m7 10 3 3 3-3" /></svg>
    </x-toolbar-button>

    <x-toolbar-button cmd="toggle" value="ht-nowrap" toggles="ht-nowrap" :label="__('Keep text on one line')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h12" /><path d="m12 7 3 3-3 3" /><path d="M17.5 4v12" /></svg>
    </x-toolbar-button>

    {!! $divider !!}

    <x-toolbar-button cmd="merge" :label="__('Merge or unmerge cells')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="4" width="15" height="12" rx="1.5" /><path d="M6 10h8m-2-2 2 2-2 2M8 8l-2 2 2 2" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="borders" toggles="ht-border" :label="__('All borders')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="14" height="14" rx="1" /><path d="M10 3v14M3 10h14" /></svg>
    </x-toolbar-button>
    <x-toolbar-button cmd="table" :label="__('Format as table')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="14" height="14" rx="1.5" /><path d="M3 7.5h14" stroke-width="3.5" /><path d="M3 12.5h14M10 7.5v9.5" /></svg>
    </x-toolbar-button>

    {!! $divider !!}

    <select data-cmd="number" class="{{ $select }} w-36" title="{{ __('Number format') }}" aria-label="{{ __('Number format') }}">
        <option value="" selected>{{ __('General') }}</option>
        <option value="ht-num-number">{{ __('Number') }} (1 234,50)</option>
        <option value="ht-num-integer">{{ __('Integer') }} (1 235)</option>
        <option value="ht-num-percent">{{ __('Percentage') }} (%)</option>
        <option value="ht-num-currency">{{ __('Currency') }} (MAD)</option>
    </select>

    {!! $divider !!}

    {{-- Rows and columns --}}
    <x-dropdown align="left" width="w-60">
        <x-slot name="trigger">
            <button type="button" title="{{ __('Rows and columns') }}" aria-label="{{ __('Rows and columns') }}"
                    class="inline-flex h-8 shrink-0 items-center gap-1 rounded-md px-1.5 text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="2.5" y="2.5" width="9" height="9" rx="1" /><path d="M2.5 7h9M7 2.5v9" /><path d="M15.5 12v6M12.5 15h6" /></svg>
                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
            </button>
        </x-slot>
        <x-slot name="content">
            <button type="button" data-cmd="row-above" class="{{ $menuItem }}">{{ __('Insert row above') }}</button>
            <button type="button" data-cmd="row-below" class="{{ $menuItem }}">{{ __('Insert row below') }}</button>
            <button type="button" data-cmd="col-before" class="{{ $menuItem }}">{{ __('Insert column before') }}</button>
            <button type="button" data-cmd="col-after" class="{{ $menuItem }}">{{ __('Insert column after') }}</button>
            <div class="my-1 border-t border-gray-100"></div>
            <button type="button" data-cmd="remove-rows" class="{{ $menuItem }} text-red-600 hover:bg-red-50">{{ __('Delete selected rows') }}</button>
            <button type="button" data-cmd="remove-cols" class="{{ $menuItem }} text-red-600 hover:bg-red-50">{{ __('Delete selected columns') }}</button>
        </x-slot>
    </x-dropdown>

    <x-toolbar-button cmd="freeze" toggles="frozen" :label="__('Freeze panes (rows above and columns before the selected cell)')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="14" height="14" rx="1" /><path d="M3 7.5h14M7.5 3v14" stroke-width="2.6" /></svg>
    </x-toolbar-button>

    <x-toolbar-button cmd="clear" :label="__('Clear formatting')">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M4 4h10M9 4l-2.5 12" /><path d="m12 12 5 5m0-5-5 5" /></svg>
    </x-toolbar-button>
</div>
