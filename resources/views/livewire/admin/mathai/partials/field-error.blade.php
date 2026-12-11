@error($name)
    <p id="{{ str_replace('.', '-', $name) }}-error" class="mt-1.5 text-sm text-error">{{ $message }}</p>
@enderror
