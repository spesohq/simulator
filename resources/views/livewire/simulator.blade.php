@php
    $methods = [
        'get' => ['label' => 'GET'],
        'post' => ['label' => 'POST'],
    ];

    $networks = [
        'at' => ['label' => 'AirtelTigo', 'icon' => asset('img/airteltigo.png')],
        'mtn' => ['label' => 'MTN', 'icon' => asset('img/mtn.png')],
        'telecel' => ['label' => 'Telecel', 'icon' => asset('img/telecel.png')],
    ];

    $aggregators = [
        'africastalking' => ['label' => "Africa's Talking", 'icon' => asset('img/africastalking.png')],
        'arkesel' => ['label' => 'Arkesel', 'icon' => asset('img/arkesel.png')],
        'korba' => ['label' => 'Korba', 'icon' => asset('img/korba.png')],
        'nalo' => ['label' => 'Nalo', 'icon' => asset('img/nalo.png')],
        'nsano' => ['label' => 'Nsano', 'icon' => asset('img/nsano.png')],
        'speso' => ['label' => 'Speso', 'icon' => asset('img/speso.png')],
        'custom' => ['label' => 'Custom', 'icon' => asset('img/custom.svg')],
    ];

    $customRequestFields = [
        'session_field' => 'Session ID field',
        'phone_field' => 'Phone field',
        'network_field' => 'Network field',
        'input_field' => 'Input field',
        'start_field' => 'New-session flag',
    ];

    $customRequestChoices = [
        'phone_format' => ['Phone format', ['international' => '233544…', 'plus' => '+233544…', 'local' => '0544…']],
        'first_input' => ['First input', ['code' => 'Dialled code', 'empty' => 'Empty']],
        'body' => ['POST body', ['json' => 'JSON', 'form' => 'Form']],
    ];

    $customResponseFields = [
        'message_field' => 'Message field',
        'action_field' => 'Action field',
        'continue_value' => 'Keep session open when action is',
    ];

    $lastStatus = $history ? end($history)['status'] : null;

    $sessionState = match (true) {
        $sessionId === null => ['Idle', 'bg-cream text-ink-mute'],
        $lastStatus === 'ended' => ['Ended', 'bg-ember-soft text-[#b83a12]'],
        $lastStatus === 'timeout' => ['Timed out', 'bg-ember-soft text-[#b83a12]'],
        default => ['Active', 'bg-[#e5f7ec] text-[#1f7a46]'],
    };
@endphp

<div class="grid flex-1 lg:min-h-0 lg:grid-cols-[22rem_minmax(0,auto)_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)]">
    <section x-data="setups" class="border-b border-ink/[0.07] bg-white p-5 sm:p-6 lg:overflow-y-auto lg:overscroll-contain lg:border-r lg:border-b-0" aria-labelledby="connection-heading">
        <div class="relative z-50 flex items-center gap-1">
            <h1 id="connection-heading" class="eyebrow mr-auto">Connection</h1>

            <div x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="tool-btn">
                    <x-icon name="bookmark" :size="14" />
                    Setups
                </button>

                <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="menu w-full">
                    <p class="px-2 pt-1 pb-2 text-xs text-ink-mute">Saved in this browser only, headers included.</p>

                    <template x-if="setups.length === 0">
                        <p class="rounded-xl bg-cream px-3 py-2.5 text-xs text-ink-mute">No saved setups yet.</p>
                    </template>

                    <ul class="max-h-56 overflow-y-auto">
                        <template x-for="(setup, index) in setups" x-bind:key="setup.name">
                            <li class="group flex items-center gap-1 rounded-xl hover:bg-cream">
                                <button type="button" x-on:click="load(setup)" class="min-w-0 flex-1 px-3 py-2 text-left">
                                    <span class="block truncate text-ink" x-text="setup.name"></span>
                                    <span class="block truncate text-xs text-ink-mute" x-text="setup.url || 'No URL'"></span>
                                </button>
                                <button type="button" x-on:click="remove(index)" class="mr-1 rounded-lg p-1.5 text-ink-mute opacity-0 transition group-hover:opacity-100 hover:text-[#b83a12] focus:opacity-100">
                                    <span class="sr-only" x-text="`Delete ${setup.name}`"></span>
                                    <x-icon name="trash" :size="14" />
                                </button>
                            </li>
                        </template>
                    </ul>

                    <form x-on:submit.prevent="save()" class="mt-2 flex gap-1.5 border-t border-ink/[0.07] pt-2">
                        <label for="setup-name" class="sr-only">Setup name</label>
                        <input id="setup-name" x-model="name" type="text" placeholder="Name this setup" maxlength="60" class="field-sm bg-cream ring-transparent">
                        <button type="submit" class="btn btn-primary h-9 shrink-0 px-3 text-xs" x-bind:disabled="name.trim() === ''">Save</button>
                    </form>
                </div>
            </div>

            <button type="button" x-on:click="copyLink()" class="tool-btn" title="Copy a link that opens this setup">
                <x-icon name="link" :size="14" />
                <span x-text="copied ? 'Copied' : 'Link'">Link</span>
            </button>
        </div>

        <div class="mt-5 space-y-4">
            <div x-data="{ url: $wire.entangle('url') }">
                <label for="url" class="field-label">Host URL</label>
                <div class="relative">
                    <input id="url" x-model="url" type="url" name="url" placeholder="https://a924d784.ngrok.io/ussd" autocomplete="off" spellcheck="false" class="field pr-11">
                    <button type="button" x-cloak x-show="url" x-on:click="url = ''" class="absolute inset-y-0 right-3 flex items-center text-ink-mute transition hover:text-ink">
                        <span class="sr-only">Clear host URL</span>
                        <x-icon name="close" :size="16" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <x-picker model="method" label="Method" placeholder="Method" :options="$methods" :selected="$method" class="z-40" />

                <x-picker model="network" label="Network" placeholder="Network" :options="$networks" :selected="$network" class="z-30" />
            </div>

            <div x-data="{ phoneNumber: $wire.entangle('phoneNumber') }">
                <label for="phone-number" class="field-label">Phone number</label>
                <div class="relative">
                    <input id="phone-number" x-model="phoneNumber" type="tel" name="phone_number" placeholder="0546628393" autocomplete="off" class="field pr-11">
                    <button type="button" x-cloak x-show="phoneNumber" x-on:click="phoneNumber = ''" class="absolute inset-y-0 right-3 flex items-center text-ink-mute transition hover:text-ink">
                        <span class="sr-only">Clear phone number</span>
                        <x-icon name="close" :size="16" />
                    </button>
                </div>
            </div>

            <x-picker model="aggregator" label="Aggregator" placeholder="Select aggregator" :options="$aggregators" :selected="$aggregator" class="z-20" />

            <fieldset x-cloak x-show="$wire.aggregator === 'custom'" class="space-y-3 rounded-2xl bg-cream p-4">
                <legend class="sr-only">Custom aggregator</legend>
                <p class="text-xs font-medium text-ink">Request</p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($customRequestFields as $key => $label)
                        <label class="block text-[0.7rem] text-ink-mute">
                            {{ $label }}
                            <input wire:model="custom.{{ $key }}" type="text" spellcheck="false" placeholder="Leave out" class="field-sm mt-1 font-mono">
                        </label>
                    @endforeach
                    @foreach ($customRequestChoices as $key => [$label, $choices])
                        <label class="block text-[0.7rem] text-ink-mute">
                            {{ $label }}
                            <select wire:model="custom.{{ $key }}" class="field-sm select mt-1">
                                @foreach ($choices as $value => $choice)
                                    <option value="{{ $value }}">{{ $choice }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>

                <p class="pt-1 text-xs font-medium text-ink">Reply</p>
                <div class="grid grid-cols-2 gap-2">
                    <label class="col-span-2 block text-[0.7rem] text-ink-mute">
                        Format
                        <select wire:model.live="custom.response" class="field-sm select mt-1">
                            <option value="json">JSON fields</option>
                            <option value="text">Plain text starting with CON or END</option>
                        </select>
                    </label>
                    <template x-if="$wire.custom.response === 'json'">
                        <div class="col-span-2 grid grid-cols-2 gap-2">
                            @foreach ($customResponseFields as $key => $label)
                                <label class="block text-[0.7rem] text-ink-mute {{ $key === 'continue_value' ? 'col-span-2' : '' }}">
                                    {{ $label }}
                                    <input wire:model="custom.{{ $key }}" type="text" spellcheck="false" class="field-sm mt-1 font-mono">
                                </label>
                            @endforeach
                        </div>
                    </template>
                </div>

                <p class="text-[0.7rem]/relaxed text-ink-mute">Blank field names are left out of the request. Use dot paths such as <code class="font-mono">data.message</code> for nested replies.</p>
            </fieldset>

            <div x-data="{ open: {{ $headers || $timeout ? 'true' : 'false' }} }" class="border-t border-ink/[0.07] pt-3">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex w-full items-center gap-2 text-xs font-medium text-ink-soft transition hover:text-ink">
                    <x-icon name="chevron" :size="14" class="transition-transform" x-bind:class="open || '-rotate-90'" />
                    Headers &amp; timeout
                    @if ($headers || $timeout)
                        <span class="ml-auto rounded-full bg-grape-soft px-2 py-0.5 text-[0.65rem] text-grape">
                            {{ collect([$headers ? count($headers).' '.str('header')->plural(count($headers)) : null, $timeout ? "{$timeout} s timeout" : null])->filter()->join(' · ') }}
                        </span>
                    @endif
                </button>

                <div x-cloak x-show="open" x-collapse>
                    <label for="timeout" class="field-label mt-4">Session timeout</label>
                    <select id="timeout" wire:model.live="timeout" class="field select">
                        @foreach (\App\Livewire\Simulator::TIMEOUTS as $seconds)
                            <option value="{{ $seconds }}">{{ $seconds ? "{$seconds} seconds" : 'Off' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[0.7rem]/relaxed text-ink-mute">Ends the session when a reply screen is left unanswered, as networks do.</p>

                    <p class="field-label mt-4">Request headers</p>
                    <div class="space-y-2">
                        @foreach ($headers as $index => $header)
                            <div wire:key="header-{{ $index }}" class="flex gap-1.5">
                                <input wire:model="headers.{{ $index }}.name" type="text" placeholder="Authorization" aria-label="Header name" spellcheck="false" class="field-sm w-2/5 bg-cream ring-transparent font-mono">
                                <input wire:model="headers.{{ $index }}.value" type="text" placeholder="Bearer …" aria-label="Header value" spellcheck="false" class="field-sm bg-cream ring-transparent font-mono">
                                <button type="button" wire:click="removeHeader({{ $index }})" class="shrink-0 rounded-lg px-2 text-ink-mute transition hover:text-[#b83a12]">
                                    <span class="sr-only">Remove header</span>
                                    <x-icon name="close" :size="14" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" wire:click="addHeader" class="tool-btn mt-2 -ml-2.5">
                        <x-icon name="plus" :size="14" />
                        Add header
                    </button>
                    <p class="mt-1 text-[0.7rem]/relaxed text-ink-mute">Sent with every request. Never put in share links.</p>
                </div>
            </div>
        </div>

        <p class="mt-6 rounded-2xl bg-cream p-4 text-xs/relaxed text-ink-mute">
            Requests are shaped the way the chosen aggregator sends them. Use a tunnel such as ngrok to reach an endpoint on your machine.
        </p>
    </section>

    @include('livewire.phone.iphone')

    <section class="flex min-w-0 flex-col border-t border-ink/[0.07] bg-white lg:min-h-0 lg:border-t-0 lg:border-l" aria-labelledby="log-heading">
        <div class="flex flex-wrap items-center gap-3 border-b border-ink/[0.07] px-5 py-4 sm:px-6">
            <h2 id="log-heading" class="eyebrow">Session log</h2>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $sessionState[1] }}">{{ $sessionState[0] }}</span>
            @if ($sessionId)
                <span class="font-mono text-xs text-ink-mute">{{ $sessionId }} · step {{ $sequence }}</span>
            @endif

            <div class="ml-auto flex items-center gap-1">
                <div x-data="tests" class="relative" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="tool-btn">
                        <x-icon name="play" :size="14" />
                        Tests
                    </button>

                    <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="menu">
                        <p class="px-2 pt-1 pb-2 text-xs/relaxed text-ink-mute">Save a session's path, then replay it after each change. Steps whose reply changed are flagged.</p>

                        <template x-if="tests.length === 0">
                            <p class="rounded-xl bg-cream px-3 py-2.5 text-xs text-ink-mute">No saved tests yet.</p>
                        </template>

                        <ul class="max-h-56 overflow-y-auto">
                            <template x-for="(test, index) in tests" x-bind:key="test.name">
                                <li class="group flex items-center gap-1 rounded-xl hover:bg-cream">
                                    <button type="button" x-on:click="run(test)" class="flex min-w-0 flex-1 items-center gap-2.5 px-3 py-2 text-left">
                                        <x-icon name="play" :size="13" class="shrink-0 text-grape" />
                                        <span class="min-w-0">
                                            <span class="block truncate text-ink" x-text="test.name"></span>
                                            <span class="block truncate font-mono text-xs text-ink-mute" x-text="test.steps.map((step) => step.input).join(' → ')"></span>
                                        </span>
                                    </button>
                                    <button type="button" x-on:click="remove(index)" class="mr-1 rounded-lg p-1.5 text-ink-mute opacity-0 transition group-hover:opacity-100 hover:text-[#b83a12] focus:opacity-100">
                                        <span class="sr-only" x-text="`Delete ${test.name}`"></span>
                                        <x-icon name="trash" :size="14" />
                                    </button>
                                </li>
                            </template>
                        </ul>

                        <form x-on:submit.prevent="save()" class="mt-2 border-t border-ink/[0.07] pt-2">
                            <div class="flex gap-1.5">
                                <label for="test-name" class="sr-only">Test name</label>
                                <input id="test-name" x-model="name" type="text" placeholder="Name this session's path" maxlength="60" class="field-sm bg-cream ring-transparent" x-bind:disabled="steps.length === 0">
                                <button type="submit" class="btn btn-primary h-9 shrink-0 px-3 text-xs" x-bind:disabled="name.trim() === '' || steps.length === 0">Save</button>
                            </div>
                            <p x-show="steps.length === 0" class="px-1 pt-1.5 text-[0.7rem] text-ink-mute">Run a session first to save its path.</p>
                        </form>
                    </div>
                </div>

                <div x-data="{ open: false }" class="relative" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="tool-btn" @disabled($history === [])>
                        <x-icon name="download" :size="14" />
                        Export
                    </button>

                    <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="menu w-48">
                        <button type="button" wire:click="export('json')" x-on:click="open = false" class="w-full rounded-xl px-3 py-2 text-left text-ink hover:bg-cream">JSON</button>
                        <button type="button" wire:click="export('markdown')" x-on:click="open = false" class="w-full rounded-xl px-3 py-2 text-left text-ink hover:bg-cream">Markdown</button>
                    </div>
                </div>
            </div>
        </div>

        @if ($replayResult)
            @php
                $passed = $replayResult['changed'] === 0 && ! $replayResult['stopped'];
            @endphp
            <div @class([
                'flex items-start gap-2.5 border-b px-5 py-3 text-xs/relaxed sm:px-6',
                'border-[#cdebd8] bg-[#eefaf2] text-[#1f7a46]' => $passed,
                'border-amber-200 bg-amber-50 text-amber-800' => ! $passed,
            ])>
                <x-icon :name="$passed ? 'check' : 'alert'" :size="15" class="mt-0.5 shrink-0" />
                <p>
                    <span class="font-medium">{{ $replayResult['name'] }}:</span>
                    @if ($passed)
                        all {{ $replayResult['ran'] }} {{ str('step')->plural($replayResult['ran']) }} matched the saved replies.
                    @else
                        {{ $replayResult['changed'] }} of {{ $replayResult['ran'] }} {{ str('step')->plural($replayResult['ran']) }} changed.
                        @if ($replayResult['stopped'])
                            The session ended after step {{ $replayResult['ran'] }} of {{ $replayResult['total'] }}.
                        @endif
                    @endif
                </p>
            </div>
        @endif

        <div x-data x-init="new MutationObserver(() => $el.scrollTop = $el.scrollHeight).observe($el, { childList: true, subtree: true })"
            class="flex-1 overflow-y-auto px-5 py-5 sm:px-6 lg:min-h-0 lg:overscroll-contain">
            @if ($history === [])
                <div class="flex h-full min-h-48 flex-col items-center justify-center text-center">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-grape-soft text-grape">
                        <x-icon name="chat" :size="20" />
                    </span>
                    <p class="mt-4 text-sm font-medium text-ink">No requests yet</p>
                    <p class="mt-1 max-w-xs text-xs/relaxed text-ink-mute">Each step of the session appears here with what was sent, what came back and how long it took.</p>
                </div>
            @else
                <ol class="space-y-3">
                    @foreach ($history as $entry)
                        @php
                            $exchange = $entry['exchange'] ?? null;
                            $length = mb_strlen($entry['output']);
                            $changed = isset($entry['expected']) && $entry['expected'] !== $entry['output'];
                            $label = match (true) {
                                $entry['status'] === 'timeout' => 'No reply',
                                $entry['step'] !== null => "Step {$entry['step']}",
                                $exchange !== null => 'Request failed',
                                default => 'Not sent',
                            };
                        @endphp
                        <li wire:key="log-{{ $loop->index }}" x-data="{ open: false, tab: 'request', copied: false }"
                            class="rounded-2xl border p-4 {{ $entry['status'] === 'error' ? 'border-ember/40 bg-ember-soft/40' : 'border-ink/[0.07]' }}">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-medium text-ink">{{ $label }}</span>
                                @if ($entry['status'] === 'ended')
                                    <span class="rounded-full bg-ember-soft px-2 py-0.5 font-medium text-[#b83a12]">Session ended</span>
                                @elseif ($entry['status'] === 'error')
                                    <span class="rounded-full bg-ember-soft px-2 py-0.5 font-medium text-[#b83a12]">Error</span>
                                @elseif ($entry['status'] === 'timeout')
                                    <span class="rounded-full bg-ember-soft px-2 py-0.5 font-medium text-[#b83a12]">Timed out</span>
                                @endif
                                @if ($changed)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">Changed</span>
                                @elseif (isset($entry['expected']))
                                    <span class="rounded-full bg-[#e5f7ec] px-2 py-0.5 font-medium text-[#1f7a46]">Matches</span>
                                @endif
                                <span class="ml-auto flex items-center gap-3 font-mono text-ink-mute">
                                    @if (! in_array($entry['status'], ['error', 'timeout']))
                                        <span @class(['font-medium text-amber-700' => $length > \App\Livewire\Simulator::MAX_MESSAGE_LENGTH])>{{ $length }}/{{ \App\Livewire\Simulator::MAX_MESSAGE_LENGTH }}</span>
                                    @endif
                                    @if ($entry['ms'] !== null)
                                        <span @class(['font-medium text-amber-700' => $entry['ms'] >= \App\Livewire\Simulator::SLOW_RESPONSE_MS])>{{ number_format($entry['ms']) }} ms</span>
                                    @endif
                                </span>
                            </div>

                            @if ($entry['status'] === 'timeout')
                                <p class="mt-3 text-[0.85rem]/relaxed text-ink-soft">{{ $entry['output'] }}</p>
                            @else
                                <p class="mt-3 flex items-baseline gap-2 font-mono text-[0.8rem] text-grape">
                                    <span class="text-ink-mute" aria-hidden="true">→</span>
                                    <span class="break-all">{{ $entry['input'] !== '' ? $entry['input'] : '(empty)' }}</span>
                                </p>

                                <div class="mt-2 flex items-baseline gap-2 text-[0.85rem]/relaxed text-ink">
                                    <span class="font-mono text-ink-mute" aria-hidden="true">←</span>
                                    <p class="min-w-0 break-words whitespace-pre-wrap">{{ $entry['output'] }}</p>
                                </div>
                            @endif

                            @if ($changed)
                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 px-3 py-2">
                                    <p class="text-[0.7rem] font-medium text-amber-800">Saved reply</p>
                                    <p class="mt-1 text-[0.8rem]/relaxed break-words whitespace-pre-wrap text-ink-soft">{{ $entry['expected'] !== '' ? $entry['expected'] : '(empty)' }}</p>
                                </div>
                            @endif

                            @foreach ($entry['warnings'] ?? [] as $warning)
                                <p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-xs/relaxed text-amber-800">
                                    <x-icon name="alert" :size="14" class="mt-0.5 shrink-0" />
                                    <span>{{ $warning }}</span>
                                </p>
                            @endforeach

                            @if ($exchange)
                                <div class="mt-3 flex items-center gap-1 border-t border-ink/[0.07] pt-3 text-xs">
                                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open"
                                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 font-medium text-ink-soft transition hover:bg-cream hover:text-ink">
                                        <x-icon name="chevron" :size="13" class="transition-transform" x-bind:class="open || '-rotate-90'" />
                                        Request &amp; response
                                    </button>
                                    @if ($exchange['response'])
                                        <span class="font-mono text-ink-mute">HTTP {{ $exchange['response']['status'] }}</span>
                                    @else
                                        <span class="text-ink-mute">No response</span>
                                    @endif
                                    <button type="button" x-on:click="navigator.clipboard.writeText(@js($exchange['curl'])); copied = true; setTimeout(() => copied = false, 1500)"
                                        class="ml-auto inline-flex items-center gap-1.5 rounded-lg px-2 py-1 font-medium text-ink-soft transition hover:bg-cream hover:text-grape">
                                        <x-icon name="copy" :size="13" />
                                        <span x-text="copied ? 'Copied' : 'Copy as cURL'">Copy as cURL</span>
                                    </button>
                                </div>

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
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
</div>
