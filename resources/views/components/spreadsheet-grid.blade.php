@props(['url', 'readonly' => false, 'submitUrl' => null])

@php
    $locale = config('app.available_locales.'.app()->getLocale());
    $messages = [
        'saved' => __('Saved'),
        'saving' => __('Saving…'),
        'unsaved' => __('Unsaved changes'),
        'loadFailed' => __('Could not load the spreadsheet'),
        'network' => __('Network error, will retry'),
        'invalid' => __('Invalid data'),
        'expired' => __('Session expired, please reload the page'),
        'failed' => __('Save failed'),
        'submitTitle' => __('Send this spreadsheet to the administration?'),
        'confirmSubmit' => __('The administration will see this version. You can keep editing it and submit again later.'),
        'submitLabel' => __('Submit'),
        'importTitle' => __('Replace the content of this spreadsheet?'),
        'importMessage' => __('The data of ":file" will replace what the spreadsheet contains now, and its formatting will be cleared.'),
        'importLabel' => __('Replace'),
        'importing' => __('Reading the file…'),
        'importUnsupported' => __('Unsupported file: use an Excel (.xlsx) or CSV file.'),
        'importInvalid' => __('The file could not be read.'),
        'importEmpty' => __('The file is empty.'),
        'importTooLarge' => __('The file is too large (at most :rows rows and :cols columns).', ['rows' => \App\Models\Spreadsheet::MAX_ROWS, 'cols' => \App\Models\Spreadsheet::MAX_COLS]),
        'imported' => __('":file" imported.'),
        'submitting' => __('Submitting…'),
        'submitted' => __('Submitted to the administration'),
        'justNow' => __('just now'),
        'formatAsTable' => __('Format as table'),
        'borders' => __('Borders'),
        'bold' => __('Bold'),
        'clearFormatting' => __('Clear formatting'),
        'selectCells' => __('Select the cells to format first.'),
    ];
@endphp

@once
    @push('head')
        @vite('resources/js/spreadsheet.js')
    @endpush
@endonce

<div id="spreadsheet"
     data-url="{{ $url }}"
     data-readonly="{{ $readonly ? 'true' : 'false' }}"
     @if ($submitUrl) data-submit-url="{{ $submitUrl }}" @endif
     data-language="{{ $locale['handsontable'] ?? 'fr-FR' }}"
     data-direction="{{ $locale['dir'] ?? 'ltr' }}"
     data-messages="{{ json_encode($messages) }}"
     {{ $attributes->merge(['class' => 'w-full']) }}></div>
