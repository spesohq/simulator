<?php

namespace App\Simulator;

/**
 * An aggregator described by the user rather than written as a class, for
 * gateways the simulator does not know. The config names the request fields,
 * how the phone number is written, and how to read the reply.
 */
class CustomAggregator
{
    public const DEFAULTS = [
        'body' => 'json',
        'session_field' => 'sessionId',
        'phone_field' => 'msisdn',
        'phone_format' => 'international',
        'network_field' => 'network',
        'input_field' => 'input',
        'first_input' => 'code',
        'start_field' => 'newSession',
        'response' => 'json',
        'message_field' => 'message',
        'action_field' => 'action',
        'continue_value' => 'input',
    ];

    protected const CHOICES = [
        'body' => ['json', 'form'],
        'phone_format' => ['international', 'plus', 'local'],
        'first_input' => ['code', 'empty'],
        'response' => ['json', 'text'],
    ];

    /** @var array<string, string> */
    public array $config;

    public function __construct(array $config = [])
    {
        $this->config = static::sanitize($config);
    }

    /**
     * Keeps only known keys with string values, so a config read from a link
     * or the browser's storage cannot inject anything else.
     *
     * @return array<string, string>
     */
    public static function sanitize(array $config): array
    {
        $clean = static::DEFAULTS;

        foreach (static::DEFAULTS as $key => $default) {
            if (! isset($config[$key]) || ! is_scalar($config[$key])) {
                continue;
            }

            $value = trim((string) $config[$key]);

            if (isset(static::CHOICES[$key]) && ! in_array($value, static::CHOICES[$key])) {
                continue;
            }

            $clean[$key] = mb_substr($value, 0, 64);
        }

        return $clean;
    }

    public function formRequest($sessionId, $phoneNumber, $network, $input, $sequence): array
    {
        $isFirst = $sequence === 1;

        $fields = [
            $this->config['session_field'] => $sessionId,
            $this->config['phone_field'] => $this->formatPhone($phoneNumber),
            $this->config['network_field'] => strtoupper($network),
            $this->config['input_field'] => $isFirst && $this->config['first_input'] === 'empty'
                ? ''
                : str_replace('#', '', (string) $input),
            $this->config['start_field'] => $isFirst,
        ];

        // A blank field name means the gateway does not send that value.
        unset($fields['']);

        return $fields;
    }

    public function interpretResponse($response): array
    {
        if ($this->config['response'] === 'text') {
            return AfricasTalking::intepretResponse((string) $response);
        }

        $message = data_get($response, $this->config['message_field']);
        $action = data_get($response, $this->config['action_field']);

        return [
            'message' => is_scalar($message) ? (string) $message : '',
            'action' => $this->normalize($action) === $this->normalize($this->config['continue_value']) ? 'input' : 'prompt',
        ];
    }

    public function sendsJson(): bool
    {
        return $this->config['body'] === 'json';
    }

    public function readsText(): bool
    {
        return $this->config['response'] === 'text';
    }

    protected function formatPhone(string $phoneNumber): string
    {
        $international = '233'.substr($phoneNumber, 1);

        return match ($this->config['phone_format']) {
            'plus' => "+{$international}",
            'local' => $phoneNumber,
            default => $international,
        };
    }

    protected function normalize(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (! is_scalar($value)) {
            return '';
        }

        return strtolower(trim((string) $value));
    }
}
