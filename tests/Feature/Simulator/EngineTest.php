<?php

namespace Tests\Feature\Simulator;

use App\Simulator\Engine;
use App\Simulator\NoAggregator;
use App\Simulator\Speso;
use App\Simulator\UnknownMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EngineTest extends TestCase
{
    use WithFaker;

    public function testItThrowsAnExceptionWithInvalidAggregator()
    {
        $this->expectException(NoAggregator::class);

        Engine::run(
            $this->faker->uuid,
            $this->faker->url,
            $this->faker->randomElement(['GET', 'POST']),
            $this->faker->randomElement(['airteltigo', 'mtn', 'glo', 'vodafone']),
            sprintf('0%d', $this->faker->randomNumber(9, true)),
            'wrong_aggregrator',
            $this->faker->randomDigit,
            $this->faker->randomDigit
        );
    }

    public function testItPostsSignedJsonForSpeso()
    {
        config([
            'services.speso.secret' => 'shhh',
            'services.speso.extension' => '10',
        ]);

        Http::fake([
            '*' => Http::response(['message' => 'Welcome', 'action' => 'input']),
        ]);

        $response = Engine::run(
            'session-1',
            'https://example.test/ussd',
            'post',
            'mtn',
            '0544909090',
            'speso',
            '*920*331*10#',
            1
        );

        $this->assertEquals(['message' => 'Welcome', 'action' => 'input'], $response);

        $payload = Speso::formRequest('session-1', '0544909090', 'mtn', '*920*331*10#', 1);

        Http::assertSent(function ($request) use ($payload) {
            return $request->hasHeader('Content-Type', 'application/json')
                && $request->hasHeader('X-Speso-Extension', '10')
                && $request->hasHeader(
                    'X-Speso-Signature',
                    'sha256='.hash_hmac('sha256', json_encode($payload), 'shhh')
                )
                && $request->body() === json_encode($payload);
        });
    }

    public function testItThrowsAnExceptionWithInvalidMethod()
    {
        $this->expectException(UnknownMethod::class);

        Engine::run(
            $this->faker->uuid,
            $this->faker->url,
            'PUT',
            $this->faker->randomElement(['airteltigo', 'mtn', 'glo', 'vodafone']),
            sprintf('0%d', $this->faker->randomNumber(9, true)),
            'korba',
            $this->faker->randomDigit,
            $this->faker->randomDigit
        );
    }
}
