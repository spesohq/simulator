<?php

namespace App\Simulator;

class Speso implements Aggregator
{
    /**
     * Speso routes a dial to an extension of its own shortcode before it ever
     * reaches your endpoint, so the code you dialled is stripped: the first
     * request carries the type "initiation" and an empty input, and every
     * request after it carries what the caller actually typed.
     */
    public static function formRequest(
        $sessionId,
        $phoneNumber,
        $network,
        $input,
        $sequence
    ) {
        $isInitiation = $sequence === 1;

        return [
            'session_id' => $sessionId,
            'msisdn' => '233'.substr($phoneNumber, 1),
            'network' => strtoupper($network),
            'input' => $isInitiation ? '' : str_replace('#', '', $input),
            'type' => $isInitiation ? 'initiation' : 'response',
        ];
    }

    /**
     * Mirrors the Speso gateway. In a reply, "end" hangs up and any other
     * action, including the documented "prompt", waits for the caller. A reply
     * with no message or no action cannot be used, so it hangs up too. The
     * values returned are the simulator's own: "input" means the session stays
     * open and "prompt" means it is over.
     */
    public static function intepretResponse($response)
    {
        $message = is_string($response['message'] ?? null) ? $response['message'] : '';
        $action = is_string($response['action'] ?? null) ? strtolower(trim($response['action'])) : 'end';
        $isOpen = trim($message) !== '' && $action !== 'end';

        return [
            'message' => $message,
            'action' => $isOpen ? 'input' : 'prompt',
        ];
    }

    /**
     * Speso signs the JSON body with the extension's signing secret so your
     * endpoint can prove the request came from Speso. Set the secret and code
     * in the environment to exercise that verification from the simulator.
     */
    public static function headers(array $payload): array
    {
        $secret = config('services.speso.secret');

        if (empty($secret)) {
            return [];
        }

        return [
            'X-Speso-Signature' => 'sha256='.hash_hmac('sha256', json_encode($payload), $secret),
            'X-Speso-Extension' => (string) config('services.speso.extension'),
        ];
    }

    /** Speso posts JSON, not a form body — the signature is taken over it. */
    public static function sendsJson(): bool
    {
        return true;
    }
}
