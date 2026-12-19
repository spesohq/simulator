@php
    $keys = [
        ['1', ''], ['2', 'ABC'], ['3', 'DEF'],
        ['4', 'GHI'], ['5', 'JKL'], ['6', 'MNO'],
        ['7', 'PQRS'], ['8', 'TUV'], ['9', 'WXYZ'],
        ['*', ''], ['0', '+'], ['#', ''],
    ];

    $alertOpen = filled($output);
    $limit = \App\Livewire\Simulator::MAX_MESSAGE_LENGTH;
    $isCut = $alertOpen && in_array($lastStatus, ['open', 'ended']) && mb_strlen($output) > $limit;
    $awaitingReply = $alertOpen && $lastStatus === 'open';
    $primaryAction = $alertOpen && ! $awaitingReply ? '$wire.dismiss()' : '$wire.sendRequest()';
@endphp

<section class="flex items-start justify-center bg-cream bg-[radial-gradient(28rem_22rem_at_12%_8%,rgba(199,125,255,0.32),transparent_70%),radial-gradient(26rem_20rem_at_92%_96%,rgba(255,138,92,0.22),transparent_70%),linear-gradient(180deg,#ffffff_0%,#e9ebec_100%)] px-5 py-8 lg:overflow-y-auto lg:overscroll-contain lg:px-10" aria-label="Phone">
    <div class="w-[300px]"
        x-data="{ input: $wire.entangle('input'), press(key) { this.input = (this.input ?? '') + key }, erase() { this.input = (this.input ?? '').slice(0, -1) } }">
        <div class="relative rounded-[3rem] bg-[linear-gradient(145deg,#6f707a_0%,#2a2b31_18%,#8e8f99_38%,#3a3b42_62%,#7d7e88_82%,#232429_100%)] p-[3px] shadow-[0_30px_60px_-24px_rgba(28,28,30,0.5)]">
            <div class="rounded-[2.9rem] bg-[#0b0b0e] p-[8px]">
                <div class="ios relative flex h-[620px] flex-col overflow-hidden rounded-[2.4rem] bg-white text-black">
                    <div class="flex items-center justify-between px-7 pt-3.5 text-[0.8rem] font-semibold" aria-hidden="true">
                        <span>9:41</span>
                        <span class="flex items-center gap-1.5">
                            <span class="flex items-end gap-[2px]"><i class="h-1.5 w-[3px] rounded-[1px] bg-black"></i><i class="h-2 w-[3px] rounded-[1px] bg-black"></i><i class="h-2.5 w-[3px] rounded-[1px] bg-black"></i><i class="h-3 w-[3px] rounded-[1px] bg-black/25"></i></span>
                            <span class="h-3 w-6 rounded-[4px] border border-black/40 p-[1.5px]"><span class="block h-full w-3/4 rounded-[2px] bg-black"></span></span>
                        </span>
                    </div>

                    {{-- iPhone 18 Pro: with part of Face ID under the screen, the Dynamic Island is about a third narrower. --}}
                    <div class="absolute top-[11px] left-1/2 flex h-[22px] w-[21%] -translate-x-1/2 items-center justify-end rounded-full bg-black pr-[7px]" aria-hidden="true">
                        <span class="size-[7px] rounded-full bg-[radial-gradient(circle_at_35%_35%,#3a3f5c_0%,#141625_55%,#05060a_100%)] ring-1 ring-white/[0.06]"></span>
                    </div>

                    <div class="flex flex-1 flex-col items-center justify-center px-6">
                        <label for="dialer-input" class="sr-only">Number to dial</label>
                        {{-- The reply typed in an alert shares the input property, so while an alert is
                             open the dialer shows nothing, keeping its height so the keypad never moves. --}}
                        @if ($alertOpen)
                            <span wire:key="dialer-hidden" class="block h-[3.15rem]" aria-hidden="true"></span>
                            <span class="mt-1 h-4" aria-hidden="true"></span>
                        @else
                            <input id="dialer-input" wire:key="dialer-live" x-model="input" x-on:keydown.enter.prevent="{{ $primaryAction }}" type="text" name="input"
                                inputmode="none" autocomplete="off" spellcheck="false"
                                class="w-full bg-transparent text-center text-[2.1rem] tracking-tight text-black caret-[#34c759] focus:outline-none">
                            <span class="mt-1 h-4 text-[0.8rem] text-[#007aff]" x-cloak x-show="input">Add Number</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 justify-items-center gap-x-5 gap-y-3 px-12 pb-11">
                        @foreach ($keys as [$digit, $letters])
                            <button type="button" x-on:click="press('{{ $digit }}')" @disabled($alertOpen)
                                class="flex size-[52px] flex-col items-center justify-center rounded-full bg-[#f0f0f4] transition duration-100 select-none active:scale-90 active:bg-[#d8d8de]"
                                aria-label="{{ $digit }}">
                                <span class="{{ $digit === '*' ? 'mt-1.5 text-[2rem] leading-[0.6]' : 'text-[1.45rem] leading-none' }}">{{ $digit }}</span>
                                @if ($letters !== '')
                                    <span class="mt-px text-[0.45rem] font-semibold tracking-[0.14em] text-black/70">{{ $letters }}</span>
                                @endif
                            </button>
                        @endforeach

                        <span aria-hidden="true"></span>

                        <button type="button" x-on:click="{{ $primaryAction }}" wire:loading.attr="disabled" wire:target="sendRequest"
                            class="flex size-[52px] items-center justify-center rounded-full bg-[#34c759] text-white shadow-[0_6px_14px_-6px_rgba(52,199,89,0.7)] transition duration-100 active:scale-90 active:bg-[#2aa148]">
                            <span class="sr-only">Call</span>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1l-2.2 2.2Z"/></svg>
                        </button>

                        <button type="button" x-on:click="erase()" x-cloak x-show="input && ! $wire.output" @disabled($alertOpen)
                            class="flex size-[52px] items-center justify-center text-[#c7c7cc] transition active:text-[#8e8e93]">
                            <span class="sr-only">Delete</span>
                            <svg width="24" height="19" viewBox="0 0 30 24" fill="currentColor" aria-hidden="true"><path d="M9.6 1.5A3 3 0 0 1 11.8.5H26a3 3 0 0 1 3 3v17a3 3 0 0 1-3 3H11.8a3 3 0 0 1-2.2-1L1 12l8.6-10.5Z"/><path d="m14.5 7.5 9 9m0-9-9 9" stroke="#fff" stroke-width="2" stroke-linecap="round"/></svg>
                        </button>
                    </div>

                    <span class="absolute bottom-[7px] left-1/2 h-[5px] w-[36%] -translate-x-1/2 rounded-full bg-black" aria-hidden="true"></span>

                    <div wire:loading.flex wire:target="sendRequest,replay" class="absolute inset-0 z-10 items-center justify-center bg-[linear-gradient(160deg,rgba(139,92,246,0.5)_0%,rgba(108,30,212,0.6)_55%,rgba(74,20,160,0.72)_100%)]">
                        <div class="flex w-[250px] items-center justify-center gap-3 rounded-[14px] bg-[#f2f2f7]/95 px-4 py-5 text-[0.82rem] shadow-[0_20px_40px_-20px_rgba(0,0,0,0.5)] backdrop-blur-xl">
                            <span class="size-4 animate-spin rounded-full border-2 border-black/15 border-t-black/60"></span>
                            USSD code running…
                        </div>
                    </div>

                    @if ($alertOpen)
                        <div wire:key="alert-{{ $sessionId }}-{{ count($history) }}" wire:loading.remove wire:target="sendRequest,replay" class="absolute inset-0 z-10 flex items-center justify-center bg-[linear-gradient(160deg,rgba(139,92,246,0.5)_0%,rgba(108,30,212,0.6)_55%,rgba(74,20,160,0.72)_100%)]" role="alertdialog" aria-live="polite" aria-label="USSD message">
                            <div x-data="countdown({{ $awaitingReply ? $timeout : 0 }})" class="w-[250px] overflow-hidden rounded-[14px] bg-[#f2f2f7]/95 text-center shadow-[0_20px_40px_-20px_rgba(0,0,0,0.5)] backdrop-blur-xl">
                                <div class="px-4 pt-4 pb-3.5">
                                    @if ($isCut)
                                        <div x-data="{ full: false }">
                                            <p x-show="! full" class="max-h-72 overflow-y-auto text-[0.82rem]/snug break-words whitespace-pre-wrap">{{ mb_substr($output, 0, $limit) }}</p>
                                            <p x-cloak x-show="full" class="max-h-72 overflow-y-auto text-[0.82rem]/snug break-words whitespace-pre-wrap">{{ $output }}</p>
                                            <button type="button" x-on:click="full = ! full" class="mt-2 rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-medium text-amber-800"
                                                x-text="full ? 'Show what the handset shows' : @js('Cut at '.$limit.' of '.mb_strlen($output).' characters · Show all')">Cut at {{ $limit }} of {{ mb_strlen($output) }} characters · Show all</button>
                                        </div>
                                    @else
                                        <p class="max-h-72 overflow-y-auto text-[0.82rem]/snug break-words whitespace-pre-wrap">{{ $output }}</p>
                                    @endif

                                    @if ($awaitingReply && $timeout)
                                        <p class="mt-2 flex items-center justify-center gap-1 text-[0.65rem] text-black/45">
                                            <x-icon name="clock" :size="11" />
                                            Session ends in <span class="font-medium tabular-nums" x-text="label">{{ intdiv($timeout, 60) }}:{{ str_pad($timeout % 60, 2, '0', STR_PAD_LEFT) }}</span>
                                        </p>
                                    @endif

                                    @if ($awaitingReply)
                                        <label for="ussd-reply" class="sr-only">Reply</label>
                                        <input id="ussd-reply" x-model="input" x-init="$nextTick(() => $el.focus())" x-on:keydown.enter.prevent="stop(); $wire.sendRequest()"
                                            type="text" inputmode="tel" autocomplete="off"
                                            class="mt-3 w-full rounded-[7px] border border-black/15 bg-white px-2 py-1.5 text-[0.82rem] focus:outline-none">
                                    @endif
                                </div>

                                @if ($awaitingReply)
                                    <div class="grid grid-cols-2 border-t border-black/15 text-[1.05rem] text-[#007aff]">
                                        <button type="button" wire:click="dismiss" class="py-2.5 transition active:bg-black/5">Cancel</button>
                                        <button type="button" x-on:click="stop(); $wire.sendRequest()" class="border-l border-black/15 py-2.5 font-semibold transition active:bg-black/5">Send</button>
                                    </div>
                                @else
                                    <button type="button" wire:click="dismiss" x-init="$nextTick(() => $el.focus())" class="w-full border-t border-black/15 py-2.5 text-[1.05rem] font-semibold text-[#007aff] transition focus:outline-none active:bg-black/5">Dismiss</button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-between text-xs text-ink-mute">
            <span>Type or tap, then <kbd class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[0.7rem] text-ink shadow-[0_1px_0_rgba(28,28,30,0.12)]">Enter</kbd></span>
            <button type="button" wire:click="cancelRequest" class="inline-flex items-center gap-1 font-medium text-ink-soft transition hover:text-grape">
                <x-icon name="refresh" :size="13" />
                Reset all
            </button>
        </div>
    </div>
</section>
