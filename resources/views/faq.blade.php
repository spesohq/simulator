@extends('layouts.app')

@section('title', 'FAQ')
@section('description', 'Frequently asked questions about the Speso USSD Simulator.')

@php
    $prefillLink = route('home', [
        'url' => 'https://birthreg.speso.co/ussd',
        'method' => 'post',
        'network' => 'mtn',
        'phone' => '0544909090',
        'aggregator' => 'nalo',
        'ussd' => '*920*28#',
    ]);

    $questions = [
        'What is a session ID?' => '
            <p>Each USSD interaction starts with a unique session ID. The simulator generates it automatically so your endpoint can track multi-step flows and keep context across every request in one conversation.</p>',

        'Can I test locally?' => '
            <p>Yes. Expose your local endpoint with a tunnel such as ngrok:</p>
            <ul>
                <li>Start your USSD endpoint, for example on port 8000</li>
                <li>Run <code>ngrok http 8000</code></li>
                <li>Use the ngrok URL as the Host URL in the simulator</li>
            </ul>',

        'What request parameters are sent?' => '
            <p>The simulator shapes each request the way your chosen aggregator does. Every request carries:</p>
            <ul>
                <li><strong>Session ID</strong> to identify the USSD session</li>
                <li><strong>Phone number</strong> of the caller, in the aggregator\'s format</li>
                <li><strong>Input</strong>, the dial code or the reply the caller typed</li>
                <li><strong>Network</strong>: AirtelTigo, MTN or Telecel</li>
                <li><strong>Aggregator-specific fields</strong>, such as whether it is a new session</li>
            </ul>',

        'Is HTTPS required?' => '
            <p>Not for testing: the simulator accepts both HTTP and HTTPS URLs. Always use HTTPS in production so traffic between the aggregator and your endpoint is encrypted.</p>',

        'How does session sequencing work?' => '
            <p>Each session keeps a step counter that goes up with every request, shown on the simulator as <strong>Step</strong>:</p>
            <ul>
                <li>Dial <code>*721#</code> → step 1</li>
                <li>Reply <code>1</code> → step 2</li>
                <li>Reply <code>2</code> → step 3</li>
            </ul>',

        'Which aggregators are supported?' => '
            <ul>
                <li><strong>Africa\'s Talking</strong>: communications API platform</li>
                <li><strong>Arkesel</strong>: bulk SMS and USSD messaging platform</li>
                <li><strong>Korba</strong>: USSD aggregator for African markets</li>
                <li><strong>Nalo</strong>: SMS and USSD solutions provider</li>
                <li><strong>Nsano</strong>: USSD platform and aggregation services</li>
                <li><strong>Speso</strong>: hosts your USSD app on a shared shortcode extension and signs each request</li>
            </ul>',

        'How should my endpoint handle errors?' => '
            <ul>
                <li><strong>Valid input</strong>: return the next menu or a confirmation</li>
                <li><strong>Invalid input</strong>: return a message asking the caller to try again</li>
                <li><strong>End of flow</strong>: return a message that closes the session</li>
            </ul>
            <p>The simulator shows whatever your endpoint returns, so you can debug as you go.</p>',

        'Can I test multiple networks?' => '
            <p>Yes. Change the network or aggregator and send a new request to check your app behaves the same across telecom providers and aggregation platforms.</p>',

        'What does the Reset button do?' => '
            <p>Reset ends the current USSD session and clears the form, so the next dial starts a brand-new session with a new session ID.</p>',

        'Can I pre-fill the form with a link?' => '
            <p>Yes. Add query parameters to the simulator URL and share it. <a class="link-underline" href="'.e($prefillLink).'">Try this example</a>.</p>
            <ul>
                <li><code>url</code>: host URL of your USSD endpoint</li>
                <li><code>method</code>: <code>get</code> or <code>post</code></li>
                <li><code>network</code>: <code>at</code>, <code>mtn</code> or <code>telecel</code></li>
                <li><code>phone</code>: phone number, for example <code>0544909090</code></li>
                <li><code>aggregator</code>: <code>africastalking</code>, <code>arkesel</code>, <code>korba</code>, <code>nalo</code>, <code>nsano</code> or <code>speso</code></li>
                <li><code>ussd</code>: the code to dial</li>
            </ul>',

        'How do I troubleshoot connection issues?' => '
            <ul>
                <li>Check the endpoint URL is correct and publicly reachable</li>
                <li>Make sure your endpoint is running on the expected port</li>
                <li>If you use ngrok, confirm the tunnel is still active</li>
                <li>Check firewall and network settings</li>
                <li>Read your endpoint logs for errors</li>
            </ul>',
    ];
@endphp

@section('content')
    <section class="mx-auto w-full max-w-3xl px-5 py-12 sm:px-6 lg:py-20">
        <div class="text-center">
            <h1 class="text-4xl/[1.05] font-medium tracking-[-0.045em] sm:text-6xl/[1.02]">Frequently asked questions</h1>
            <p class="mx-auto mt-5 max-w-xl text-base/relaxed">Everything you need to know about testing USSD flows with the simulator.</p>
        </div>

        <div x-data="{ open: 0 }" class="mt-12 space-y-2">
            @foreach ($questions as $question => $answer)
                <div class="overflow-hidden rounded-[1.25rem] border border-ink/[0.07] bg-white">
                    <button type="button" x-on:click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                        x-bind:aria-expanded="open === {{ $loop->index }}" aria-controls="faq-{{ $loop->index }}"
                        class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left">
                        <span class="text-[1.05rem] font-medium text-ink">{{ $question }}</span>
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-cream text-ink transition"
                            x-bind:class="open === {{ $loop->index }} && 'rotate-180 bg-grape-soft text-grape'">
                            <x-icon name="chevron" :size="16" />
                        </span>
                    </button>

                    <div id="faq-{{ $loop->index }}" x-cloak x-show="open === {{ $loop->index }}" x-collapse class="prose-sim px-6 pb-6">
                        {!! $answer !!}
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
