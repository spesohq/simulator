@extends('layouts.app')

@section('title', 'How it works')
@section('description', 'Learn how to use the Speso USSD Simulator to test and debug your USSD applications.')

@php
    $steps = [
        [
            'icon' => 'globe',
            'title' => 'Configure your endpoint',
            'body' => '
                <ul>
                    <li><strong>Host URL</strong>: the full URL of your USSD endpoint, such as <code>https://api.example.com/ussd</code></li>
                    <li><strong>Method</strong>: <code>GET</code> or <code>POST</code></li>
                    <li><strong>Network</strong>: AirtelTigo, MTN or Telecel</li>
                    <li><strong>Phone number</strong>: ten digits starting with 0</li>
                    <li><strong>Aggregator</strong>: Africa\'s Talking, Arkesel, Korba, Nalo, Nsano or Speso</li>
                </ul>',
        ],
        [
            'icon' => 'phone',
            'title' => 'Dial a USSD code',
            'body' => '
                <p>Type the code on the simulator\'s phone, such as <code>*721#</code>, and press Send or Enter. Reply to each menu the same way, for example <code>1</code> or <code>2</code>.</p>
                <p>The input clears after every request, ready for the next reply.</p>',
        ],
        [
            'icon' => 'chat',
            'title' => 'Read the response',
            'body' => '
                <p>The simulator forwards your input to your endpoint in the aggregator\'s format and shows the reply on the phone, exactly as a caller would see it.</p>
                <p>The session badge on the form shows the session ID and step, so you can match each request to your logs.</p>',
        ],
        [
            'icon' => 'refresh',
            'title' => 'Reset and start over',
            'body' => '
                <p>Reset ends the session and clears the form, so your next dial starts a fresh session with a new session ID.</p>',
        ],
    ];

    $tips = [
        'Make sure your endpoint is publicly reachable, or tunnel to it with ngrok',
        'Try every network and aggregator your app supports',
        'Watch your endpoint logs to see the exact requests the simulator sends',
        'Test the unhappy paths too: invalid replies, timeouts and early exits',
    ];
@endphp

@section('content')
    <section class="mx-auto w-full max-w-3xl px-5 py-12 sm:px-6 lg:py-20">
        <div class="text-center">
            <h1 class="text-4xl/[1.05] font-medium tracking-[-0.045em] sm:text-6xl/[1.02]">How it works</h1>
            <p class="mx-auto mt-5 max-w-xl text-base/relaxed">The simulator stands in for the aggregator and the caller, so you can test your USSD endpoint before you integrate it.</p>
        </div>

        <ol class="mt-12 space-y-3">
            @foreach ($steps as $step)
                <li class="flex flex-col gap-4 rounded-[1.25rem] border border-ink/[0.07] bg-white p-6 sm:flex-row sm:gap-5 sm:p-7">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-grape-soft text-grape">
                        <x-icon :name="$step['icon']" :size="20" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink-mute">Step {{ $loop->iteration }}</p>
                        <h2 class="mt-1 text-xl font-medium tracking-[-0.03em]">{{ $step['title'] }}</h2>
                        <div class="prose-sim mt-3 [&_code]:break-all">{!! $step['body'] !!}</div>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-3 rounded-[1.25rem] bg-ink p-6 text-cream sm:p-7">
            <h2 class="text-xl font-medium tracking-[-0.03em] text-white">Tips for a smooth test run</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                @foreach ($tips as $tip)
                    <li class="flex gap-3 text-sm/relaxed text-cream/80">
                        <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-lime" />
                        {{ $tip }}
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('home') }}" class="btn mt-8 bg-lime text-ink hover:bg-lime-deep">
                Open the simulator
                <x-icon name="arrow" :size="16" />
            </a>
        </div>
    </section>
@endsection
