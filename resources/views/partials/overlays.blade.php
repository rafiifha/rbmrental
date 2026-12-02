{{-- ============ Toast ============ --}}
<div x-data aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-0 z-[100] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6">
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div class="pointer-events-auto relative w-full max-w-sm overflow-hidden rounded-2xl bg-ink text-white shadow-pop ring-1 ring-white/10
                    transition-all duration-300 ease-out"
             :class="t.visible ? 'translate-y-0 opacity-100 scale-100' : 'translate-y-3 opacity-0 scale-95'"
             @mouseenter="$store.toasts.pause(t.id)" @mouseleave="$store.toasts.resume(t.id)" role="status">
            <div class="flex items-start gap-3 p-4 pr-11">
                <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full"
                      :class="{
                        'bg-white text-ink': t.type === 'success' || t.type === 'info',
                        'bg-red-500 text-white': t.type === 'error',
                        'bg-amber-400 text-ink': t.type === 'warning',
                      }">
                    <span x-show="t.type === 'success'"><i data-lucide="check" class="size-3.5" stroke-width="3"></i></span>
                    <span x-show="t.type === 'error'"><i data-lucide="x" class="size-3.5" stroke-width="3"></i></span>
                    <span x-show="t.type === 'warning'"><i data-lucide="triangle-alert" class="size-3.5" stroke-width="2.5"></i></span>
                    <span x-show="t.type === 'info'"><i data-lucide="info" class="size-3.5" stroke-width="2.5"></i></span>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium leading-6" x-text="t.title"></p>
                    <p x-show="t.message" class="mt-0.5 text-[13px] leading-5 text-neutral-400" x-text="t.message"></p>
                    <template x-if="t.action">
                        <a :href="t.action.url" target="_blank" rel="noopener"
                           class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg bg-white px-3 text-xs font-medium text-ink hover:bg-neutral-200">
                            <span x-text="t.action.label"></span>
                        </a>
                    </template>
                </div>
            </div>
            <button type="button" class="absolute right-3 top-3 grid size-7 place-items-center rounded-lg text-neutral-500 hover:bg-white/10 hover:text-white"
                    @click="$store.toasts.dismiss(t.id)" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="size-4"></i>
            </button>
            <div x-show="t.duration" class="absolute inset-x-0 bottom-0 h-0.5 bg-white/10">
                <div class="h-full origin-left bg-white/60" :style="`animation: toast-progress ${t.duration}ms linear forwards; animation-play-state: ${t.timer ? 'running' : 'paused'}`"></div>
            </div>
        </div>
    </template>
</div>
<style>@keyframes toast-progress { from { transform: scaleX(1) } to { transform: scaleX(0) } }</style>

{{-- ============ Dialog konfirmasi ============ --}}
<div x-data x-cloak x-show="$store.confirm.open" class="fixed inset-0 z-[90] grid place-items-center p-4"
     @keydown.escape.window="$store.confirm.open && $store.confirm.close(false)" role="dialog" aria-modal="true">
    <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="$store.confirm.close(false)"></div>
    <div x-show="$store.confirm.open"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         class="relative w-full max-w-md rounded-2xl bg-paper p-6 shadow-pop"
         x-effect="$store.confirm.open && $nextTick(() => $refs.confirmBtn.focus())">
        <div class="flex gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-full"
                  :class="$store.confirm.danger ? 'bg-red-50 text-danger' : 'bg-neutral-100 text-ink'">
                <span x-show="$store.confirm.danger"><i data-lucide="trash-2" class="size-5"></i></span>
                <span x-show="!$store.confirm.danger"><i data-lucide="circle-alert" class="size-5"></i></span>
            </span>
            <div class="min-w-0 pt-1">
                <h2 class="text-base font-semibold tracking-tight" x-text="$store.confirm.title"></h2>
                <p class="mt-1.5 text-sm leading-6 text-muted" x-text="$store.confirm.message"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-secondary" @click="$store.confirm.close(false)" x-text="$store.confirm.cancelText"></button>
            <button type="button" x-ref="confirmBtn" class="btn" :class="$store.confirm.danger ? 'btn-danger' : 'btn-primary'"
                    @click="$store.confirm.close(true)" x-text="$store.confirm.confirmText"></button>
        </div>
    </div>
</div>

{{-- ============ Lightbox gambar ============ --}}
<div x-data x-cloak x-show="$store.lightbox.src" x-transition.opacity
     class="fixed inset-0 z-[95] flex flex-col items-center justify-center gap-4 bg-black/90 p-6 backdrop-blur"
     @click="$store.lightbox.src = null" @keydown.escape.window="$store.lightbox.src = null">
    <img :src="$store.lightbox.src" :alt="$store.lightbox.title" class="max-h-[80vh] max-w-full rounded-xl object-contain shadow-2xl" @click.stop>
    <p class="text-sm font-medium text-white" x-text="$store.lightbox.title"></p>
    <button type="button" class="absolute right-5 top-5 grid size-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Tutup">
        <i data-lucide="x" class="size-5"></i>
    </button>
</div>
