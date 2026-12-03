{{-- Dropzone upload gambar. Param: $name, $current (url|null), $required (bool), $hint --}}
<div x-data="filePreview(@js($current))">
    <label @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)"
           class="relative flex aspect-[4/3] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed transition
                  {{ $errors->has($name) ? 'border-danger' : 'border-line hover:border-neutral-400' }}"
           :class="dragging && '!border-brand bg-neutral-50'">
        <template x-if="preview">
            <img :src="preview" alt="Pratinjau" class="absolute inset-0 size-full object-cover">
        </template>
        <div class="relative flex flex-col items-center gap-2 rounded-xl px-4 py-3 text-center transition"
             :class="preview ? 'bg-black/60 text-white opacity-0 hover:opacity-100 backdrop-blur-sm' : 'text-muted'">
            <i data-lucide="image-up" class="size-7"></i>
            <span class="text-sm font-medium" x-text="preview ? 'Ganti gambar' : 'Klik atau seret gambar ke sini'"></span>
            <span class="text-xs opacity-80">{{ $hint }}</span>
        </div>
        <input x-ref="file" type="file" name="{{ $name }}" accept="image/*" class="sr-only" @change="pick($event)" {{ $required ? 'required' : '' }}>
    </label>
    <p x-show="fileName" x-cloak class="hint truncate" x-text="fileName"></p>
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
