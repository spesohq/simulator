<?php

namespace App\Simulator;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class Engine
{
    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $custom
     */
    public static function run(
        $sessionId,
        $url,
        $method,
        $network,
        $phoneNumber,
        $aggregatorName,
        $input,
        $sequence,
        ?Exchange $exchange = null,
        array $headers = [],
        array $custom = []
    ) {
        $response = null;
        $aggregator = static::getAggregator($aggregatorName, $custom);

        if ($aggregator === null) {
            throw NoAggregator::create();
        }

        $isCustom = $aggregator instanceof CustomAggregator;

        $payload = $isCustom
            ? $aggregator->formRequest($sessionId, $phoneNumber, $network, $input, $sequence)
            : $aggregator::formRequest($sessionId, $phoneNumber, $network, $input, $sequence);

        $aggregatorHeaders = ! $isCustom && method_exists($aggregator, 'headers')
            ? $aggregator::headers($payload)
            : [];

        $request = Http::withHeaders([...$aggregatorHeaders, ...$headers])
            ->beforeSending(fn (Request $sent) => $exchange?->captureRequest($sent));

        if ($method == 'get') {
            $response = $request->get($url, $payload);
        }

        if ($method == 'post') {
            // Aggregators that sign the request body post JSON, so the bytes the
            // endpoint verifies are the bytes the signature was taken over.
            $sendsJson = $isCustom
                ? $aggregator->sendsJson()
                : method_exists($aggregator, 'sendsJson') && $aggregator::sendsJson();

            $response = $sendsJson
                ? $request->asJson()->post($url, $payload)
                : $request->asForm()->post($url, $payload);
        }

        if ($response === null) {
            throw UnknownMethod::create();
        }

        $exchange?->captureResponse($response);

        if ($isCustom) {
            return $aggregator->interpretResponse(
                $aggregator->readsText() ? $response->body() : $response->json()
            );
        }

        return $aggregator::intepretResponse(
            $aggregatorName === 'africastalking'
                ? $response->body()
                : $response->json()
        );
    }

    protected static function getAggregator($aggregatorName, array $custom = [])
    {
        return match ($aggregatorName) {
            'korba' => Korba::class,
            'nsano' => Nsano::class,
            'nalo' => Nalo::class,
            'arkesel' => Arkesel::class,
            'africastalking' => AfricasTalking::class,
            'speso' => Speso::class,
            'custom' => new CustomAggregator($custom),
            default => null,
        };
    }
}
