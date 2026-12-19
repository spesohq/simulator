    <section class="flex items-start justify-center bg-cream px-5 py-8 lg:px-10" aria-label="Phone">
        <div class="w-[290px] lg:sticky lg:top-[5.5rem]">
            <div class="relative rounded-[3rem] bg-[linear-gradient(145deg,#6f707a_0%,#2a2b31_18%,#8e8f99_38%,#3a3b42_62%,#7d7e88_82%,#232429_100%)] p-[3px] shadow-[0_30px_60px_-24px_rgba(28,28,30,0.5)]">
                <div class="rounded-[2.9rem] bg-[#0b0b0e] p-[8px]">
                    <div class="relative flex h-[560px] flex-col overflow-hidden rounded-[2.4rem] bg-[radial-gradient(circle_at_20%_15%,#c77dff_0%,#6c1ed4_45%,#2b0a63_100%)]">
                        <div class="flex items-center justify-between px-6 pt-3.5 text-[0.68rem] font-semibold text-white" aria-hidden="true">
                            <span>9:41</span>
                            <span class="flex items-center gap-1.5">
                                <span class="flex items-end gap-0.5"><i class="h-1.5 w-0.5 rounded-sm bg-white"></i><i class="h-2 w-0.5 rounded-sm bg-white"></i><i class="h-2.5 w-0.5 rounded-sm bg-white"></i><i class="h-3 w-0.5 rounded-sm bg-white/50"></i></span>
                                <span class="h-2.5 w-5 rounded-[3px] border border-white/80 p-px"><span class="block h-full w-3/4 rounded-[1px] bg-white"></span></span>
                            </span>
                        </div>

                        <div class="absolute top-[10px] left-1/2 h-[24px] w-[31%] -translate-x-1/2 rounded-full bg-black" aria-hidden="true"></div>

                        <div class="flex flex-1 flex-col justify-center px-3.5 pb-8">
                            <div class="rounded-[1.3rem] bg-white/95 p-4 shadow-[0_24px_50px_-20px_rgba(0,0,0,0.6)] backdrop-blur-xl">
                                <div class="max-h-64 min-h-36 overflow-y-auto" aria-live="polite">
                                    <p wire:loading.remove wire:target="sendRequest" class="text-[0.85rem]/relaxed break-words whitespace-pre-wrap {{ $output ? 'text-ink' : 'text-ink-mute' }}">{{ $output ?: 'Dial a USSD code, for example *721#, to start a session.' }}</p>

                                    <p wire:loading.flex wire:target="sendRequest" class="items-center gap-3 text-[0.85rem] text-ink-mute">
                                        <span class="size-4 animate-spin rounded-full border-2 border-grape/25 border-t-grape"></span>
                                        USSD code running…
                                    </p>
                                </div>

                                <div x-data="{ input: $wire.entangle('input') }" class="mt-3">
                                    <label for="ussd-input" class="sr-only">USSD code or reply</label>
                                    <input id="ussd-input" x-model="input" x-on:keydown.enter.prevent="$wire.sendRequest()" type="text" name="input" placeholder="*721#" autocomplete="off" inputmode="tel"
                                        class="w-full border-b-2 border-grape/30 bg-transparent px-1 py-2 font-mono text-sm text-ink placeholder:text-ink-mute/70 focus:border-grape focus:outline-none">
                                </div>

                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <button type="button" wire:click="cancelRequest" class="inline-flex items-center justify-center gap-1.5 rounded-full py-2 text-sm font-medium text-ink transition hover:bg-ink/5">
                                        <x-icon name="refresh" :size="14" />
                                        Reset
                                    </button>
                                    <button type="button" wire:click="sendRequest" wire:loading.attr="disabled" wire:target="sendRequest" class="inline-flex items-center justify-center gap-1.5 rounded-full bg-grape py-2 text-sm font-medium text-white transition hover:bg-grape-deep disabled:opacity-60">
                                        Send
                                        <x-icon name="arrow" :size="14" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <span class="absolute bottom-[6px] left-1/2 h-[4px] w-[34%] -translate-x-1/2 rounded-full bg-white/40" aria-hidden="true"></span>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-center text-xs text-ink-mute">Press <kbd class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[0.7rem] text-ink shadow-[0_1px_0_rgba(28,28,30,0.12)]">Enter</kbd> to send</p>
        </div>
    </section>

