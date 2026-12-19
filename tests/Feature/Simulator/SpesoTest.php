<?php

namespace Tests\Feature\Simulator;

use App\Simulator\Speso;
use Illuminate\Foundation\Testing\WithFaker;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SpesoTest extends TestCase
{
    use WithFaker;

    public static function networks(): array
    {
        return [
            ['at', 'AT'],
            ['mtn', 'MTN'],
            ['telecel', 'TELECEL'],
        ];
    }

    #[DataProvider('networks')]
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

    #[DataProvider('networks')]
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

    public static function actionsThatKeepTheSessionOpen(): array
    {
        return [
            ['prompt'],
            ['input'],
            [' PROMPT '],
        ];
    }

    #[DataProvider('actionsThatKeepTheSessionOpen')]
    public function testAnyActionButEndKeepsTheSessionOpen($action)
    {
        $response = Speso::intepretResponse([
            'message' => 'Hello World',
            'action' => $action,
        ]);

        $this->assertEquals([
            'message' => 'Hello World',
            'action' => 'input',
        ], $response);
    }

    public static function repliesThatEndTheSession(): array
    {
        return [
            'end' => [['message' => 'Done', 'action' => 'end'], 'Done'],
            'end in capitals' => [['message' => 'Done', 'action' => ' END '], 'Done'],
            'no action' => [['message' => 'Done'], 'Done'],
            'action that is not text' => [['message' => 'Done', 'action' => true], 'Done'],
            'no message' => [['action' => 'prompt'], ''],
            'blank message' => [['message' => '  ', 'action' => 'prompt'], '  '],
            'message that is not text' => [['message' => ['Done'], 'action' => 'prompt'], ''],
            'not JSON' => [null, ''],
        ];
    }

    #[DataProvider('repliesThatEndTheSession')]
    public function testAnEndedOrUnreadableResponseHangsUp($reply, $message)
    {
        $this->assertEquals([
            'message' => $message,
            'action' => 'prompt',
        ], Speso::intepretResponse($reply));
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
