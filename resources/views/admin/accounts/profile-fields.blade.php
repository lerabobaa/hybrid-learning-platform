@php
    $name = old('name');
    $email = old('email');
@endphp

<x-input label="Ім’я та прізвище" name="name" autocomplete="name" maxlength="255" :value="is_string($name) ? $name : ($admin->name ?? '')" :livewire="false" required />
<x-input label="Електронна пошта" name="email" type="email" autocomplete="email" maxlength="255" :value="is_string($email) ? $email : ($admin->email ?? '')" :livewire="false" required />
