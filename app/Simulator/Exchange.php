<?php

namespace App\Simulator;

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;

class Exchange
{
    /** Bodies past this length are cut so one huge reply cannot bloat the Livewire payload. */
    public const MAX_BODY_LENGTH = 10000;

    /** Headers the HTTP client adds itself, which only add noise to the inspector and the cURL command. */
    protected const CLIENT_HEADERS = ['user-agent', 'content-length', 'host'];

    /** Transport, caching and security headers servers and CDNs add, which say nothing about the USSD reply. */
    protected const SERVER_HEADERS = [
        'date', 'connection', 'keep-alive', 'transfer-encoding', 'content-length', 'server', 'vary',
        'set-cookie', 'cache-control', 'pragma', 'expires', 'etag', 'last-modified', 'age', 'via',
        'alt-svc', 'nel', 'report-to', 'server-timing', 'speculation-rules', 'strict-transport-security',
        'x-frame-options', 'x-content-type-options', 'x-xss-protection', 'referrer-policy',
        'content-security-policy', 'permissions-policy', 'cf-ray', 'cf-cache-status',
    ];

    /** @var array{method: string, url: string, headers: array<string, string>, body: string}|null */
    public ?array $request = null;

    /** @var array{status: int, headers: array<string, string>, body: string}|null */
    public ?array $response = null;

    public function captureRequest(Request $request): void
    {
        $this->request = [
            'method' => strtoupper($request->method()),
            'url' => $request->url(),
            'headers' => $this->flattenHeaders($request->headers(), self::CLIENT_HEADERS),
            'body' => $request->body(),
        ];
    }

    public function captureResponse(Response $response): void
    {
        $this->response = [
            'status' => $response->status(),
            'headers' => $this->flattenHeaders($response->headers(), self::SERVER_HEADERS),
            'body' => $response->body(),
        ];
    }

    public function toCurl(): ?string
    {
        if ($this->request === null) {
            return null;
        }

        $parts = ["curl -X {$this->request['method']} ".$this->quote($this->request['url'])];

        foreach ($this->request['headers'] as $name => $value) {
            $parts[] = '-H '.$this->quote("{$name}: {$value}");
        }

        if ($this->request['body'] !== '') {
            $parts[] = '--data-raw '.$this->quote($this->request['body']);
        }

        return implode(" \\\n  ", $parts);
    }

    /**
     * @return array{
     *     request: array{method: string, url: string, headers: array<string, string>, body: string}|null,
     *     response: array{status: int, headers: array<string, string>, body: string}|null,
     *     curl: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'request' => $this->request === null ? null : [
                ...$this->request,
                'body' => $this->present($this->decodeForm($this->request)),
            ],
            'response' => $this->response === null ? null : [
                ...$this->response,
                'body' => $this->present($this->response['body']),
            ],
            'curl' => $this->toCurl(),
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $headers
     * @param  array<int, string>  $hidden
     * @return array<string, string>
     */
    protected function flattenHeaders(array $headers, array $hidden): array
    {
        $flat = [];

        foreach ($headers as $name => $values) {
            if (in_array(strtolower($name), $hidden)) {
                continue;
            }

            $flat[$name] = implode(', ', (array) $values);
        }

        return $flat;
    }

    /**
     * Form bodies arrive percent-encoded, which hides the dialled code behind
     * escapes such as %2A, so the inspector shows one decoded field per line.
     *
     * @param  array{method: string, url: string, headers: array<string, string>, body: string}  $request
     */
    protected function decodeForm(array $request): string
    {
        $contentType = $request['headers']['Content-Type'] ?? '';

        if (! str_contains($contentType, 'application/x-www-form-urlencoded') || $request['body'] === '') {
            return $request['body'];
        }

        $lines = [];

        foreach (explode('&', $request['body']) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');

            $lines[] = urldecode($name).' = '.urldecode($value);
        }

        return implode("\n", $lines);
    }

    protected function present(string $body): string
    {
        $decoded = json_decode($body, true);

        if (is_array($decoded)) {
            $body = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if (mb_strlen($body) > self::MAX_BODY_LENGTH) {
            return mb_substr($body, 0, self::MAX_BODY_LENGTH)."\n… cut at ".number_format(self::MAX_BODY_LENGTH).' characters';
        }

        return $body;
    }

    protected function quote(string $value): string
    {
        return "'".str_replace("'", "'\\''", $value)."'";
    }
}
