<?php

namespace Tests\Feature\Simulator;

use App\Simulator\Speso;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class SpesoTest extends TestCase
{
    use WithFaker;

    public function networks()
    {
        return [
            ['at', 'AT'],
            ['mtn', 'MTN'],
            ['telecel', 'TELECEL'],
        ];
    }

    /** @dataProvider networks */
    public function testTheFirstRequestIsAnInitiationWithNoInput($networkName, $networkValue)
    {
        $sessionId = $this->faker->uuid;
        $phoneNumber = sprintf('0%d', $this->faker->randomNumber(9, true));

        $request = Speso::formRequest(
            $sessionId,
            $phoneNumber,
            $networkName,
            '*920*331*10#',
            1
        );

        $this->assertEquals([
            'session_id' => $sessionId,
            'msisdn' => '233'.substr($phoneNumber, 1),
            'network' => $networkValue,
            // Speso resolves the extension itself, so the dialled code never
            // reaches the endpoint.
            'input' => '',
            'type' => 'initiation',
        ], $request);
    }

    /** @dataProvider networks */
    public function testLaterRequestsCarryTheCallersInput($networkName, $networkValue)
    {
        $sessionId = $this->faker->uuid;
        $phoneNumber = sprintf('0%d', $this->faker->randomNumber(9, true));

        $request = Speso::formRequest(
            $sessionId,
            $phoneNumber,
            $networkName,
            '2',
            $this->faker->numberBetween(2)
        );

        $this->assertEquals([
            'session_id' => $sessionId,
            'msisdn' => '233'.substr($phoneNumber, 1),
            'network' => $networkValue,
            'input' => '2',
            'type' => 'response',
        ], $request);
    }

    public function testItParsesTheCorrectResponseWithInput()
    {
        $response = Speso::intepretResponse([
            'message' => 'Hello World',
            'action' => 'input',
        ]);

        $this->assertEquals([
            'message' => 'Hello World',
            'action' => 'input',
        ], $response);
    }

    public function testItParsesTheCorrectResponseWithPrompt()
    {
        $response = Speso::intepretResponse([
            'message' => 'Goodbye',
            'action' => 'prompt',
        ]);

        $this->assertEquals([
            'message' => 'Goodbye',
            'action' => 'prompt',
        ], $response);
    }

    public function testAnEndedOrUnreadableResponseHangsUp()
    {
        $this->assertEquals([
            'message' => 'Done',
            'action' => 'prompt',
        ], Speso::intepretResponse(['message' => 'Done', 'action' => 'end']));

        $this->assertEquals([
            'message' => '',
            'action' => 'prompt',
        ], Speso::intepretResponse([]));
    }

    public function testItIsNotSignedWithoutASecret()
    {
        config(['services.speso.secret' => null]);

        $this->assertSame([], Speso::headers(['session_id' => 'abc']));
    }

    public function testItSignsTheJsonBodyWithTheExtensionSecret()
    {
        config([
            'services.speso.secret' => 'shhh',
            'services.speso.extension' => '10',
        ]);

        $payload = Speso::formRequest('abc', '0544909090', 'mtn', '', 1);

        $this->assertSame([
            'X-Speso-Signature' => 'sha256='.hash_hmac('sha256', json_encode($payload), 'shhh'),
            'X-Speso-Extension' => '10',
        ], Speso::headers($payload));
    }
}
