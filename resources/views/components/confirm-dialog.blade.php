{{-- Fenêtre de confirmation de l'application, ouverte depuis JavaScript par window.appConfirm() (resources/js/confirm-dialog.js). --}}
<dialog id="app-confirm" aria-labelledby="app-confirm-title"
        class="w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-0 text-start shadow-xl backdrop:bg-gray-900/40 backdrop:backdrop-blur-[1px]">
    <form method="dialog" class="p-6">
        <div class="flex items-start gap-4">
            <span data-icon class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.49 2.5c.67-1.17 2.35-1.17 3.02 0l6.28 10.88c.67 1.17-.17 2.62-1.51 2.62H3.72c-1.34 0-2.18-1.45-1.51-2.62L8.49 2.5ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" /></svg>
            </span>
            <div class="min-w-0">
                <h3 id="app-confirm-title" data-title class="text-base font-semibold text-gray-900"></h3>
                <p data-message class="mt-2 text-sm leading-relaxed text-gray-600"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="submit" value="cancel" data-cancel
                    class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400">
                {{ __('Cancel') }}
            </button>
            <button type="submit" value="confirm" data-confirm data-default-label="{{ __('Confirm') }}"
                    class="inline-flex h-9 items-center rounded-lg px-4 text-sm font-medium text-white shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1"></button>
        </div>
    </form>
</dialog>
