<?php

namespace App\Simulator;

use App\Simulator\NoAggregator;
use App\Simulator\UnknownMethod;
use Illuminate\Support\Facades\Http;

class Engine
{
    public static function run(
        $sessionId,
        $url,
        $method,
        $network,
        $phoneNumber,
        $aggregatorName,
        $input,
        $sequence
    ) {
        $response = null;
        $aggregator = static::getAggregator($aggregatorName);

        if ($aggregator === null) {
            throw NoAggregator::create();
        }

        $payload = $aggregator::formRequest(
            $sessionId,
            $phoneNumber,
            $network,
            $input,
            $sequence
        );

        $request = Http::withHeaders(
            method_exists($aggregator, 'headers') ? $aggregator::headers($payload) : []
        );

        if ($method == 'get') {
            $response = $request->get($url, $payload);
        }

        if ($method == 'post') {
            // Aggregators that sign the request body post JSON, so the bytes the
            // endpoint verifies are the bytes the signature was taken over.
            $response = method_exists($aggregator, 'sendsJson') && $aggregator::sendsJson()
                ? $request->asJson()->post($url, $payload)
                : $request->asForm()->post($url, $payload);
        }

        if ($response === null) {
            throw UnknownMethod::create();
        }

        return $aggregator::intepretResponse(
            $aggregatorName === 'africastalking'
                ? $response->body()
                : $response->json()
        );
    }

    protected static function getAggregator($aggregatorName)
    {
        if ($aggregatorName === 'korba') {
            return Korba::class;
        }

        if ($aggregatorName === 'nsano') {
            return Nsano::class;
        }

        if ($aggregatorName === 'nalo') {
            return Nalo::class;
        }

        if ($aggregatorName === 'arkesel') {
            return Arkesel::class;
        }

        if ($aggregatorName === 'africastalking') {
            return AfricasTalking::class;
        }

        if ($aggregatorName === 'speso') {
            return Speso::class;
        }

        return null;
    }
}
