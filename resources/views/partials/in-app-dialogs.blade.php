{{-- In-app Toast & Modal Dialogs (replaces native browser alert/confirm/prompt) --}}
<div id="rdh-toast-container" class="fixed top-5 right-5 z-[9999] space-y-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

<div id="rdh-confirm-modal" class="hidden fixed inset-0 z-[9998] bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-stone-900 border border-stone-700 text-stone-100 rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
            </div>
            <div>
                <h3 class="font-serif text-base font-bold text-white">{{ __('Please Confirm') }}</h3>
                <p id="rdh-confirm-message" class="text-xs text-stone-300 mt-1 leading-relaxed"></p>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-1">
            <button type="button" id="rdh-confirm-cancel" class="px-4 py-2 rounded-xl border border-stone-700 text-stone-300 text-xs font-semibold hover:bg-stone-800">{{ __('Cancel') }}</button>
            <button type="button" id="rdh-confirm-ok" class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">{{ __('Confirm') }}</button>
        </div>
    </div>
</div>

<div id="rdh-prompt-modal" class="hidden fixed inset-0 z-[9998] bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-stone-900 border border-stone-700 text-stone-100 rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <h3 id="rdh-prompt-message" class="font-serif text-base font-bold text-white"></h3>
        <input type="text" id="rdh-prompt-input" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-stone-100 px-3.5 py-2 text-xs focus:border-amber-500 focus:outline-none">
        <div class="flex justify-end gap-2 pt-1">
            <button type="button" id="rdh-prompt-cancel" class="px-4 py-2 rounded-xl border border-stone-700 text-stone-300 text-xs font-semibold hover:bg-stone-800">{{ __('Cancel') }}</button>
            <button type="button" id="rdh-prompt-ok" class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">{{ __('Apply') }}</button>
        </div>
    </div>
</div>

<script>
window.rdhToast = function(message, type = 'success') {
    const container = document.getElementById('rdh-toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    const palette = type === 'error'
        ? 'bg-rose-950/95 border-rose-500/40 text-rose-100'
        : 'bg-stone-900/95 border-amber-500/40 text-stone-100';
    toast.className = `pointer-events-auto rounded-2xl border px-4 py-3 shadow-2xl text-xs flex items-center justify-between gap-3 ${palette}`;
    toast.innerHTML = `<span class="leading-relaxed"></span><button type="button" class="text-stone-400 hover:text-white text-sm leading-none">&times;</button>`;
    toast.querySelector('span').textContent = message;
    toast.querySelector('button').onclick = () => toast.remove();
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4500);
};

window.rdhConfirmForm = function(event, message) {
    event.preventDefault();
    const form = event.target;
    const modal = document.getElementById('rdh-confirm-modal');
    const msgEl = document.getElementById('rdh-confirm-message');
    const okBtn = document.getElementById('rdh-confirm-ok');
    const cancelBtn = document.getElementById('rdh-confirm-cancel');
    if (!modal || !msgEl) return false;

    msgEl.textContent = message;
    modal.classList.remove('hidden');

    const cleanup = () => {
        modal.classList.add('hidden');
        okBtn.onclick = null;
        cancelBtn.onclick = null;
    };
    cancelBtn.onclick = cleanup;
    okBtn.onclick = () => {
        cleanup();
        form.submit();
    };
    return false;
};

window.rdhPrompt = function(message, defaultVal = '') {
    return new Promise((resolve) => {
        const modal = document.getElementById('rdh-prompt-modal');
        const msgEl = document.getElementById('rdh-prompt-message');
        const inputEl = document.getElementById('rdh-prompt-input');
        const okBtn = document.getElementById('rdh-prompt-ok');
        const cancelBtn = document.getElementById('rdh-prompt-cancel');
        if (!modal || !msgEl || !inputEl) return resolve(null);

        msgEl.textContent = message;
        inputEl.value = defaultVal;
        modal.classList.remove('hidden');
        inputEl.focus();

        const cleanup = (val) => {
            modal.classList.add('hidden');
            okBtn.onclick = null;
            cancelBtn.onclick = null;
            resolve(val);
        };
        cancelBtn.onclick = () => cleanup(null);
        okBtn.onclick = () => cleanup(inputEl.value);
    });
};
</script>
