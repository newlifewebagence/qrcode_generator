@props(['model', 'label', 'value'])

<div>
    <label for="{{ $model }}-hex" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div class="mt-1.5 flex items-center gap-2 rounded-lg border border-slate-300 p-1.5 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-200">
        <input type="color" wire:model.live.debounce.150ms="{{ $model }}" aria-label="{{ $label }} (sélecteur)"
               class="h-9 w-12 cursor-pointer rounded-md border-0 bg-transparent p-0">
        <input id="{{ $model }}-hex" type="text" maxlength="7" wire:model.live.debounce.400ms="{{ $model }}"
               class="w-full border-0 bg-transparent font-mono text-sm uppercase text-slate-900 focus:outline-none">
    </div>
    @error($model) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
</div>
