@props(['label', 'name', 'type' => 'text', 'compact' => false])

<label {{ $attributes->class('block text-sm') }}>
    <span @class(['text-stone-600', 'sm:sr-only' => $compact])>{{ $label }}</span>
    <input type="{{ $type }}" wire:model.blur="{{ $name }}" @class([
        'w-full rounded border px-2 py-1.5',
        'mt-1' => ! $compact,
        'mt-1 sm:mt-0' => $compact,
        'border-red-400 bg-red-50' => $errors->has($name),
        'border-stone-300 bg-white' => ! $errors->has($name),
    ])>
    @error($name) <span class="mt-1 block text-xs text-red-700">{{ $message }}</span> @enderror
</label>
