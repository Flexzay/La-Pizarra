{{-- Campo de formulario con etiqueta y mensaje de error --}}
@props(['name', 'label', 'type' => 'text'])
<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name) }}" @endif
           {{ $attributes->class([
               'h-11 w-full rounded-lg border bg-white px-3.5 text-sm placeholder:text-zinc-400 focus:outline-none focus:ring-2 dark:bg-zinc-900',
               'border-red-400 focus:ring-red-500/20 dark:border-red-500/60' => $errors->has($name),
               'border-zinc-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-zinc-800' => ! $errors->has($name),
           ]) }}>
    @error($name)
        <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
