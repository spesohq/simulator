<?php

namespace App\Livewire;

use App\Simulator\CustomAggregator;
use App\Simulator\Engine;
use App\Simulator\Exchange;
use App\Simulator\NoFalseValue;
use Exception;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Simulator extends Component
{
    /** The longest message a handset shows in one USSD screen; longer replies are cut off. */
    public const MAX_MESSAGE_LENGTH = 182;

    /** Gateways give an endpoint only a few seconds before they drop the session. */
    public const SLOW_RESPONSE_MS = 3000;

    public const TIMEOUTS = [0, 20, 30, 60, 120];

    public const AGGREGATORS = ['korba', 'nsano', 'nalo', 'arkesel', 'africastalking', 'speso', 'custom'];

    /** Keeps a replayed test from hammering an endpoint. */
    public const MAX_REPLAY_STEPS = 30;

    public $sessionId;
    public $sequence;
    public $url;
    public $method;
    public $network;
    public $phoneNumber;
    public $aggregator;
    public $input;
    public $output;

    /** @var array<int, array{name: string, value: string}> */
    public array $headers = [];

    /** @var array<string, string> */
    public array $custom = CustomAggregator::DEFAULTS;

    public int $timeout = 0;

    /** @var array<int, array{step: ?int, input: string, output: string, status: string, ms: ?int, warnings: array<int, string>, exchange: ?array, expected?: string}> */
    public array $history = [];

    /** @var array{name: string, total: int, ran: int, changed: int, stopped: bool}|null */
    public ?array $replayResult = null;

    public function mount()
    {
        $this->url = request()->query('url', $this->url);
        $this->method = request()->query('method', $this->method);
        $this->network = request()->query('network', $this->network);
        $this->phoneNumber = request()->query('phone', $this->phoneNumber);
        $this->aggregator = request()->query('aggregator', $this->aggregator);
        $this->input = request()->query('ussd', $this->input);
        $this->timeout = $this->validTimeout(request()->query('timeout'));

        $custom = json_decode((string) request()->query('custom'), true);

        if (is_array($custom)) {
            $this->custom = CustomAggregator::sanitize($custom);
        }
    }

    public function sendRequest()
    {
        $sent = (string) $this->input;
        $startedAt = hrtime(true);
        $exchange = new Exchange;

        if ($this->sequence === null) {
            $this->history = [];
            $this->replayResult = null;
        }

        try {
            if ($this->hasFalseValue()) {
                throw NoFalseValue::create();
            }

            $response = Engine::run(
                $this->getSessionId(),
                $this->url,
                $this->method,
                $this->network,
                $this->phoneNumber,
                $this->aggregator,
                $this->input,
                $this->nextSequence(),
                $exchange,
                $this->requestHeaders(),
                $this->custom
            );

            $this->output = $response['message'];

            $this->record($sent, $response['action'] === 'input' ? 'open' : 'ended', $startedAt, $exchange);
        } catch(Exception $exception) {
            $this->output = "An Error Occured\n{$exception->getMessage()}";

            $this->record($sent, 'error', $startedAt, $exchange);
        } finally {
            $this->input = '';
        }
    }

    /**
     * Runs a saved path from a fresh session and marks every step whose reply
     * differs from the one saved with the test.
     *
     * @param  array<int, array{input?: mixed, output?: mixed}>  $steps
     */
    public function replay(string $name, array $steps): void
    {
        $steps = array_slice(array_values(array_filter(
            $steps,
            fn ($step) => is_array($step) && is_string($step['input'] ?? null)
        )), 0, self::MAX_REPLAY_STEPS);

        $this->sessionId = null;
        $this->sequence = null;
        $ran = 0;

        foreach ($steps as $step) {
            $this->input = $step['input'];

            $this->sendRequest();

            $ran++;

            $last = array_key_last($this->history);

            $this->history[$last]['expected'] = is_string($step['output'] ?? null) ? $step['output'] : '';

            if ($this->history[$last]['status'] !== 'open') {
                break;
            }
        }

        $this->replayResult = [
            'name' => mb_substr($name, 0, 80),
            'total' => count($steps),
            'ran' => $ran,
            'changed' => count(array_filter($this->history, fn ($entry) => $entry['output'] !== $entry['expected'])),
            'stopped' => $ran < count($steps),
        ];
    }

    /** Called by the phone when the caller has left the reply screen open for longer than the timeout. */
    public function expire(): void
    {
        if ($this->sessionId === null || $this->timeout === 0) {
            return;
        }

        $this->output = 'Session timed out';

        $this->history[] = [
            'step' => null,
            'input' => '',
            'output' => "No reply within {$this->timeout} s, so the network ended the session.",
            'status' => 'timeout',
            'ms' => null,
            'warnings' => [],
            'exchange' => null,
        ];
    }

    public function dismiss(): void
    {
        $this->sessionId = null;
        $this->sequence = null;
        $this->output = null;
        $this->input = '';
    }

    public function cancelRequest()
    {
        $this->sessionId = null;
        $this->sequence = null;
        $this->history = [];

        return redirect()->route('home');
    }

    public function addHeader(): void
    {
        $this->headers[] = ['name' => '', 'value' => ''];
    }

    public function removeHeader(int $index): void
    {
        unset($this->headers[$index]);

        $this->headers = array_values($this->headers);
    }

    /** Loads a setup saved in the browser, keeping only the values the simulator knows. */
    public function applySetup(array $setup): void
    {
        $this->url = is_string($setup['url'] ?? null) ? $setup['url'] : $this->url;
        $this->method = in_array($setup['method'] ?? null, ['get', 'post'], true) ? $setup['method'] : $this->method;
        $this->network = in_array($setup['network'] ?? null, ['at', 'mtn', 'telecel'], true) ? $setup['network'] : $this->network;
        $this->phoneNumber = is_string($setup['phoneNumber'] ?? null) ? $setup['phoneNumber'] : $this->phoneNumber;
        $this->aggregator = in_array($setup['aggregator'] ?? null, self::AGGREGATORS, true) ? $setup['aggregator'] : $this->aggregator;
        $this->custom = CustomAggregator::sanitize(is_array($setup['custom'] ?? null) ? $setup['custom'] : []);
        $this->timeout = $this->validTimeout($setup['timeout'] ?? 0);
        $this->headers = $this->validHeaders(is_array($setup['headers'] ?? null) ? $setup['headers'] : []);
    }

    public function export(string $format): StreamedResponse
    {
        $isMarkdown = $format === 'markdown';
        $name = 'ussd-session-'.($this->sessionId ?? now()->format('Ymd-His')).($isMarkdown ? '.md' : '.json');

        $contents = $isMarkdown ? $this->toMarkdown() : json_encode([
            'exported_at' => now()->toIso8601String(),
            'connection' => $this->connection(),
            'steps' => $this->redactedHistory(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response()->streamDownload(fn () => print($contents), $name);
    }

    /**
     * A link that opens the simulator with the current connection and the code
     * that started the session. Headers stay out of it, as they often hold keys.
     */
    public function shareUrl(): string
    {
        $firstInput = $this->history[0]['input'] ?? $this->input;

        return route('home', array_filter([
            'url' => $this->url,
            'method' => $this->method,
            'network' => $this->network,
            'phone' => $this->phoneNumber,
            'aggregator' => $this->aggregator,
            'ussd' => $firstInput,
            'timeout' => $this->timeout ?: null,
            'custom' => $this->aggregator === 'custom' ? json_encode($this->custom) : null,
        ], fn ($value) => filled($value)));
    }

    public function render()
    {
        return view('livewire.simulator');
    }

    protected function record(string $sent, string $status, int $startedAt, Exchange $exchange): void
    {
        $ms = (int) round((hrtime(true) - $startedAt) / 1e6);

        $this->history[] = [
            'step' => $status === 'error' ? null : $this->sequence,
            'input' => $sent,
            'output' => (string) $this->output,
            'status' => $status,
            'ms' => $exchange->request === null ? null : $ms,
            'warnings' => $status === 'error' ? [] : $this->warningsFor((string) $this->output, $ms),
            'exchange' => $exchange->request === null ? null : $exchange->toArray(),
        ];
    }

    /** @return array<int, string> */
    protected function warningsFor(string $message, int $ms): array
    {
        $warnings = [];

        $length = mb_strlen($message);

        if ($length > self::MAX_MESSAGE_LENGTH) {
            $warnings[] = "{$length} characters. Handsets show only the first ".self::MAX_MESSAGE_LENGTH.', so the rest is cut off.';
        }

        if ($ms >= self::SLOW_RESPONSE_MS) {
            $seconds = number_format($ms / 1000, 1);

            $warnings[] = "Took {$seconds} s. Gateways drop sessions that take more than a few seconds to answer.";
        }

        return $warnings;
    }

    /** @return array<string, string> */
    protected function requestHeaders(): array
    {
        $headers = [];

        foreach ($this->validHeaders($this->headers) as $header) {
            if ($header['name'] === '') {
                continue;
            }

            $headers[$header['name']] = $header['value'];
        }

        return $headers;
    }

    /** @return array<int, array{name: string, value: string}> */
    protected function validHeaders(array $headers): array
    {
        $valid = [];

        foreach (array_slice($headers, 0, 20) as $header) {
            if (! is_array($header)) {
                continue;
            }

            $name = is_string($header['name'] ?? null) ? trim($header['name']) : '';

            // Header names are tokens; anything else would break the request.
            if ($name !== '' && ! preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name)) {
                continue;
            }

            $valid[] = [
                'name' => $name,
                'value' => is_string($header['value'] ?? null) ? str_replace(["\r", "\n"], '', $header['value']) : '',
            ];
        }

        return $valid;
    }

    protected function validTimeout(mixed $timeout): int
    {
        $timeout = (int) $timeout;

        return in_array($timeout, self::TIMEOUTS, true) ? $timeout : 0;
    }

    /**
     * Exports end up in bug reports, so the values of headers the user added,
     * which usually carry API keys, are masked wherever they were recorded.
     */
    protected function redactedHistory(): array
    {
        $secrets = array_filter($this->requestHeaders(), fn ($value) => $value !== '');

        if ($secrets === []) {
            return $this->history;
        }

        return array_map(function ($entry) use ($secrets) {
            if ($entry['exchange'] === null) {
                return $entry;
            }

            foreach ($secrets as $name => $value) {
                if (isset($entry['exchange']['request']['headers'][$name])) {
                    $entry['exchange']['request']['headers'][$name] = '[redacted]';
                }

                $entry['exchange']['curl'] = str_replace("{$name}: {$value}", "{$name}: [redacted]", (string) $entry['exchange']['curl']);
            }

            return $entry;
        }, $this->history);
    }

    /** @return array<string, mixed> */
    protected function connection(): array
    {
        return array_filter([
            'url' => $this->url,
            'method' => $this->method,
            'network' => $this->network,
            'phone' => $this->phoneNumber,
            'aggregator' => $this->aggregator,
            'session_id' => $this->sessionId,
            'custom' => $this->aggregator === 'custom' ? $this->custom : null,
        ], fn ($value) => filled($value));
    }

    protected function toMarkdown(): string
    {
        $lines = ['# USSD session '.($this->sessionId ?? ''), ''];

        foreach ($this->connection() as $key => $value) {
            $lines[] = "- **{$key}:** ".(is_array($value) ? json_encode($value) : $value);
        }

        foreach ($this->history as $index => $entry) {
            $title = $entry['step'] !== null ? "Step {$entry['step']}" : ucfirst($entry['status']);
            $timing = $entry['ms'] !== null ? " · {$entry['ms']} ms" : '';

            $lines[] = '';
            $lines[] = '## '.($index + 1).". {$title} ({$entry['status']}{$timing})";
            $lines[] = '';
            $lines[] = '**Sent:** `'.($entry['input'] !== '' ? $entry['input'] : '(empty)').'`';
            $lines[] = '';
            $lines[] = '```';
            $lines[] = $entry['output'];
            $lines[] = '```';

            foreach ($entry['warnings'] as $warning) {
                $lines[] = "> ⚠ {$warning}";
            }

            if (isset($entry['expected']) && $entry['expected'] !== $entry['output']) {
                $lines[] = '';
                $lines[] = '**Expected:**';
                $lines[] = '```';
                $lines[] = $entry['expected'];
                $lines[] = '```';
            }
        }

        return implode("\n", $lines)."\n";
    }

    public function getSessionId()
    {
        if ($this->sessionId === null) {
            $this->sessionId = bin2hex(random_bytes(5));
        }

        return $this->sessionId;
    }

    public function nextSequence()
    {
        if ($this->sequence === null) {
            $this->sequence = 0;
        }

        return ++$this->sequence;
    }

    public function hasFalseValue()
    {
        if (! filter_var($this->url, FILTER_VALIDATE_URL)) {
            return true;
        }

        if (! in_array($this->method, ['get', 'post'])) {
            return true;
        }

        if (
            ! in_array(
                $this->network,
                ['at', 'mtn', 'telecel']
            )
        ) {
            return true;
        }

        if (
            strlen($this->phoneNumber) !== 10
            || $this->phoneNumber[0] !== '0'
        ) {
            return true;
        }

        if (! in_array($this->aggregator, self::AGGREGATORS)) {
            return true;
        }

        if (strlen($this->input) === 0) {
            return true;
        }

        return false;
    }
}
