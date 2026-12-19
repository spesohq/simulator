@php
    $limit = \App\Livewire\Simulator::MAX_MESSAGE_LENGTH;
    $exchange = $entry['exchange'] ?? null;
    $status = $entry['status'];
    $length = mb_strlen($entry['output']);
    $changed = isset($entry['expected']) && $entry['expected'] !== $entry['output'];
    $isLast = $loop->last;

    $label = match (true) {
        $status === 'timeout' => 'No reply',
        $entry['step'] !== null => "Step {$entry['step']}",
        $exchange !== null => 'Request failed',
        default => 'Not sent',
    };

    $marker = match ($status) {
        'open' => 'bg-grape-soft text-grape ring-white',
        'ended' => 'bg-ink text-white ring-white',
        'timeout' => 'bg-amber-100 text-amber-800 ring-white',
        default => 'bg-ember-soft text-[#b83a12] ring-white',
    };

    $reply = match (true) {
        $status === 'error' => 'bg-ember-soft/60 text-[#7a2a0e]',
        $changed => 'bg-cream text-ink ring-1 ring-amber-300',
        default => 'bg-cream text-ink',
    };
@endphp

<li wire:key="log-{{ $loop->index }}" x-data="{ open: false, tab: 'request', copied: false }" class="relative pb-6 pl-10 last:pb-0">
    @unless ($isLast)
        <span class="absolute top-7 bottom-0 left-[0.8125rem] w-px bg-ink/[0.12]" aria-hidden="true"></span>
    @endunless

    <span class="absolute top-0 left-0 flex size-[1.625rem] items-center justify-center rounded-full text-[0.7rem] font-semibold ring-4 {{ $marker }}" aria-hidden="true">
        @if ($status === 'timeout')
            <x-icon name="clock" :size="13" />
        @elseif ($status === 'error')
            !
        @else
            {{ $entry['step'] }}
        @endif
    </span>

    <div class="flex min-h-[1.625rem] flex-wrap items-center gap-x-2 gap-y-1 text-xs">
        <span class="font-medium text-ink">{{ $label }}</span>
        @if ($status === 'ended')
            <span class="rounded-full bg-ink/[0.06] px-2 py-0.5 font-medium text-ink-soft">Session ended</span>
        @elseif ($status === 'error')
            <span class="rounded-full bg-ember-soft px-2 py-0.5 font-medium text-[#b83a12]">Error</span>
        @elseif ($status === 'timeout')
            <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Timed out</span>
        @endif
        @if ($changed)
            <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Changed</span>
        @elseif (isset($entry['expected']))
            <span class="rounded-full bg-[#e5f7ec] px-2 py-0.5 font-medium text-[#1f7a46]">Matches</span>
        @endif
    </div>

    @if ($status === 'timeout')
        <p class="mt-2 text-[0.85rem]/relaxed text-ink-mute">{{ $entry['output'] }}</p>
    @else
        <div class="mt-2 flex justify-end">
            <span @class([
                'max-w-[85%] rounded-2xl rounded-br-md px-3 py-1.5 font-mono text-[0.8rem] break-all',
                'bg-grape text-white' => $entry['input'] !== '',
                'bg-grape-soft text-grape/70 italic' => $entry['input'] === '',
            ])>{{ $entry['input'] !== '' ? $entry['input'] : '(empty)' }}</span>
        </div>

        <div class="mt-2 max-w-[92%]">
            <p class="rounded-2xl rounded-bl-md px-3.5 py-2.5 text-[0.85rem]/relaxed break-words whitespace-pre-wrap {{ $reply }}">{{ $entry['output'] }}</p>

            @if ($changed)
                <div class="mt-1.5 rounded-2xl rounded-bl-md border border-dashed border-amber-300 px-3.5 py-2">
                    <p class="text-[0.7rem] font-medium text-amber-800">Saved reply</p>
                    <p class="mt-0.5 text-[0.8rem]/relaxed break-words whitespace-pre-wrap text-ink-soft">{{ $entry['expected'] !== '' ? $entry['expected'] : '(empty)' }}</p>
                </div>
            @endif

            @foreach ($entry['warnings'] ?? [] as $warning)
                <p class="mt-1.5 flex items-start gap-1.5 text-xs/relaxed text-amber-800">
                    <x-icon name="alert" :size="13" class="mt-0.5 shrink-0" />
                    <span>{{ $warning }}</span>
                </p>
            @endforeach

            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 pl-1 text-[0.7rem] text-ink-mute">
                @if ($status !== 'error')
                    <span @class(['font-mono', 'font-medium text-amber-700' => $length > $limit])>{{ $length }}/{{ $limit }}</span>
                @endif
                @if ($entry['ms'] !== null)
                    <span @class(['font-mono', 'font-medium text-amber-700' => $entry['ms'] >= \App\Livewire\Simulator::SLOW_RESPONSE_MS])>{{ number_format($entry['ms']) }} ms</span>
                @endif
                @if ($exchange)
                    @if ($exchange['response'])
                        <span @class(['font-mono', 'text-[#b83a12]' => $exchange['response']['status'] >= 400])>HTTP {{ $exchange['response']['status'] }}</span>
                    @else
                        <span>No response</span>
                    @endif

                    <span class="ml-auto flex items-center gap-0.5">
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open"
                            class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium text-ink-soft transition hover:bg-cream hover:text-ink">
                            <x-icon name="chevron" :size="12" class="transition-transform" x-bind:class="open || '-rotate-90'" />
                            Request &amp; response
                        </button>
                        <button type="button" x-on:click="navigator.clipboard.writeText(@js($exchange['curl'])); copied = true; setTimeout(() => copied = false, 1500)"
                            class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium text-ink-soft transition hover:bg-cream hover:text-grape">
                            <x-icon name="copy" :size="12" />
                            <span x-text="copied ? 'Copied' : 'Copy as cURL'">Copy as cURL</span>
                        </button>
                    </span>
                @endif
            </div>
        </div>

        @if ($exchange)
            <div x-cloak x-show="open" x-collapse>
                <div class="mt-2 flex gap-1 rounded-lg bg-cream p-0.5 text-xs font-medium" role="tablist">
                    @foreach (['request' => 'Request', 'response' => 'Response'] as $tab => $tabLabel)
                        <button type="button" role="tab" x-on:click="tab = '{{ $tab }}'" x-bind:aria-selected="tab === '{{ $tab }}'"
                            class="flex-1 rounded-md py-1 transition" x-bind:class="tab === '{{ $tab }}' ? 'bg-white text-ink shadow-sm' : 'text-ink-mute hover:text-ink'">
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                @foreach (['request', 'response'] as $tab)
                    @php $part = $exchange[$tab]; @endphp
                    <div x-show="tab === '{{ $tab }}'" class="mt-2 space-y-2 font-mono text-[0.72rem]/relaxed">
                        @if ($part === null)
                            <p class="rounded-lg bg-cream px-3 py-2 font-sans text-xs text-ink-mute">The endpoint could not be reached, so nothing came back.</p>
                        @else
                            <p class="break-all text-ink">
                                @if ($tab === 'request')
                                    <span class="font-semibold text-grape">{{ $part['method'] }}</span> {{ $part['url'] }}
                                @else
                                    <span @class(['font-semibold', 'text-emerald-700' => $part['status'] < 400, 'text-[#b83a12]' => $part['status'] >= 400])>HTTP {{ $part['status'] }}</span>
                                @endif
                            </p>
                            @if ($part['headers'])
                                <dl class="rounded-lg bg-cream px-3 py-2">
                                    @foreach ($part['headers'] as $name => $value)
                                        <div class="flex gap-2"><dt class="shrink-0 text-ink-mute">{{ $name }}:</dt><dd class="min-w-0 break-all text-ink">{{ $value }}</dd></div>
                                    @endforeach
                                </dl>
                            @endif
                            <pre class="max-h-64 overflow-auto rounded-lg bg-ink px-3 py-2 text-[#e8e8ec] whitespace-pre-wrap break-all">{{ $part['body'] !== '' ? $part['body'] : '(empty body)' }}</pre>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</li>
