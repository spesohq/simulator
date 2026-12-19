@props(['model', 'label', 'placeholder', 'options', 'selected' => null])

<div x-data="{ value: $wire.entangle('{{ $model }}'), open: false, options: @js($options) }"
    x-on:click.outside="open = false" x-on:keydown.escape="open = false" {{ $attributes->class('relative') }}>
    <label for="{{ $model }}-picker" class="field-label">{{ $label }}</label>

    <button type="button" id="{{ $model }}-picker" x-on:click="open = ! open" aria-haspopup="listbox" x-bind:aria-expanded="open"
        class="field cursor-pointer justify-between text-left">
        <span class="flex min-w-0 items-center gap-3">
            <img x-cloak x-show="value && options[value]?.icon" x-bind:src="value ? options[value]?.icon : ''" alt="" class="size-6 shrink-0 rounded-md object-contain">
            <span x-text="value ? (options[value]?.label ?? value) : @js($placeholder)" x-bind:class="value ? 'text-ink' : 'text-ink-mute'"
                class="truncate">{{ $options[$selected]['label'] ?? $placeholder }}</span>
        </span>
        <x-icon name="chevron" :size="18" class="shrink-0 text-ink-mute transition" x-bind:class="open && 'rotate-180'" />
    </button>

    <ul x-cloak x-show="open" x-transition.opacity.duration.150ms role="listbox" aria-labelledby="{{ $model }}-picker"
        class="absolute inset-x-0 top-full z-30 mt-2 max-h-80 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-[0_24px_50px_-20px_rgba(28,28,30,0.35)] ring-1 ring-ink/5">
        @foreach ($options as $value => $option)
            <li>
                <button type="button" role="option" x-bind:aria-selected="value === @js($value)" x-on:click="value = @js($value); open = false"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition hover:bg-cream"
                    x-bind:class="value === @js($value) && 'bg-grape-soft text-grape hover:bg-grape-soft'">
                    @if ($option['icon'] ?? null)
                        <img src="{{ $option['icon'] }}" alt="" class="size-6 shrink-0 rounded-md object-contain">
                    @endif
                    <span class="flex-1">{{ $option['label'] }}</span>
                    <x-icon name="check" :size="16" class="text-grape" x-show="value === '{{ $value }}'" />
                </button>
            </li>
        @endforeach
    </ul>
</div>
