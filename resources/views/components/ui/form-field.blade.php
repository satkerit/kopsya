{{--
    Label + kontrol + helper + error.

    Id yang dihasilkan (pakai di input sebagai aria-describedby):
      {{ $for }}-helper  (bila ada helper)
      {{ $for }}-error   (bila ada error)

    Contoh:
      <x-ui.form-field label="Email" for="email" :error="$errors->first('email')" helper="Email institusi" required>
          <input id="email" aria-required="true"
                 aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                 @if ($errors->has('email')) aria-describedby="email-error" @endif>
      </x-ui.form-field>
--}}
@props([
    'label',
    'for',
    'error' => null,
    'helper' => null,
    'required' => false,
])

@php
    $helperId = $helper ? $for.'-helper' : null;
    $errorId = $error ? $for.'-error' : null;
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1 min-w-0']) }}>
    <label for="{{ $for }}" class="block text-xs font-semibold uppercase tracking-[0.08em] text-ink-soft focus-visible\:outline focus-visible\:outline-2 focus-visible\:outline-accent">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($helper)
        <p id="{{ $helperId }}" class="text-xs text-ink-soft/80">{{ $helper }}</p>
    @endif

    @if ($error)
        <p id="{{ $errorId }}" class="text-xs font-medium text-danger" role="alert">{{ $error }}</p>
    @endif
</div>
