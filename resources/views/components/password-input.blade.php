{{-- Kolom kata sandi dengan tombol mata (resources/js/password-toggle.js). Atribut lain diteruskan ke <input>. --}}
@props(['name', 'id' => null, 'invalid' => false])

@php $id ??= $name; @endphp

<div class="relative mt-1.5">
    <input type="password" name="{{ $name }}" id="{{ $id }}"
           {{ $attributes->class(['field-input mt-0 pr-12', 'field-input-invalid' => $invalid]) }}>
    <button type="button" data-password-toggle aria-controls="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi" hidden
            class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-ink-700 hover:text-ink-900 focus-visible:outline-2 focus-visible:outline-primary-600">
        <svg data-icon-show class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
        </svg>
        <svg data-icon-hide class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.2 3.2M6.6 6.6A17.3 17.3 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/>
        </svg>
    </button>
</div>

