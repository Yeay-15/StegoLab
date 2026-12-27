@props(['name', 'id' => null, 'placeholder' => 'Pilih…'])
<div x-data="selectDropdown()" data-placeholder="{{ $placeholder }}"
     @click.outside="open = false"
     @keydown.escape.window="open = false"
     @keydown.arrow-down.prevent="moveFocus(1)"
     @keydown.arrow-up.prevent="moveFocus(-1)"
     class="relative w-full">
    <button type="button" x-ref="trigger" @click="renderMenu(); open = !open" :aria-expanded="open" aria-haspopup="listbox"
            class="flex h-11 w-full items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-left text-sm text-slate-900 shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <span x-text="label || placeholder" class="truncate"></span>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 dark:text-slate-400" x-bind:class="open && 'rotate-180'" />
    </button>
    <div x-show="open" x-cloak x-ref="menu" role="listbox" @click="selectFromMenu($event)"
         x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         class="absolute left-0 right-0 top-full z-30 mt-1.5 max-h-60 space-y-0.5 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-900"></div>
    <select x-ref="select" name="{{ $name }}" @if($id) id="{{ $id }}" @endif tabindex="-1" aria-hidden="true" class="sr-only" {{ $attributes }}>{{ $slot }}</select>
</div>
