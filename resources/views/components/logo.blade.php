<span {{ $attributes->merge(['class' => 'inline-flex']) }}>
    <img src="{{ asset('brand/logo-light.svg') }}" alt="StegoLab" class="h-full w-auto dark:hidden">
    <img src="{{ asset('brand/logo-dark.svg') }}" alt="StegoLab" class="hidden h-full w-auto dark:block">
</span>
