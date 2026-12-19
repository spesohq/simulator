<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Simulator;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SimulatorTest extends TestCase
{
    use WithFaker;

    protected $url;
    protected $method;
    protected $network;
    protected $phoneNumber;
    protected $aggregator;
    protected $input;

    protected function setUp(): void
    {
        parent::setUp();

        $this->url = $this->faker->url;
        $this->method = $this->faker->randomElement(['get', 'post']);
        $this->network = $this->faker->randomElement(['at', 'mtn', 'telecel']);
        $this->phoneNumber = sprintf('0%d', $this->faker->randomNumber(9, true));
        $this->aggregator = $this->faker->randomElement(['korba', 'nsano']);
        $this->input = $this->faker->randomDigit;
    }

    public static function falseValues(): array
    {
        return [
            ['wrong url', null, null, null, null, null,],
            [null, 'PUT', null, null, null, null,],
            [null, null, 15, null, null, null,],
            [null, null, null, '4323423', null, null,],
            [null, null, null, null, 'unknown network', null,],
            [null, null, null, null, null, '',],
        ];
    }

    #[DataProvider('falseValues')]
    public function testDisplaysExceptionWhenThereAFalseValue(
        $url,
        $method,
        $network,
        $phoneNumber,
        $aggregator,
        $input
    ) {
        $url = $url ?? $this->url;
        $method = $method ?? $this->method;
        $network = $network ?? $this->network;
        $phoneNumber = $phoneNumber ?? $this->phoneNumber;
        $aggregator = $aggregator ?? $this->aggregator;
        $input = $input ?? $this->input;

        Livewire::test(Simulator::class)
            ->set('url', $url)
            ->set('method', $method)
            ->set('network', $network)
            ->set('phoneNumber', $phoneNumber)
            ->set('aggregator', $aggregator)
            ->set('input', $input)
            ->call('sendRequest')
            ->assertSet('output', "An Error Occured\nPlease check your request and try again.")
            ->assertSee("An Error Occured\nPlease check your request and try again.");
    }

    public function testTheSessionIdCanBeReset()
    {
        Http::fakeSequence()
            ->push([
                'message' => 'Hello World 1',
                'ussdServiceOp' => 1,
            ])
            ->push([
                'message' => 'Hello World 2',
                'ussdServiceOp' => 18,
            ])
            ->push([
                'message' => 'Hello World 3',
                'ussdServiceOp' => 18,
            ]);

        $sessionId = null;

        Livewire::test(Simulator::class)
            ->set('url', $this->url)
            ->set('method', 'post')
            ->set('network', $this->network)
            ->set('phoneNumber', $this->phoneNumber)
            ->set('aggregator', 'korba')
            ->set('input', $this->input)
            ->call('sendRequest')
            ->assertSet('output', "Hello World 1")
            ->assertSee("Hello World 1")
            ->tap(function ($livewire) use (&$sessionId) {
                $sessionId = $livewire->get('sessionId');
            })
            ->set('input', $this->input)
            ->call('sendRequest')
            ->assertSet('output', "Hello World 2")
            ->assertSee("Hello World 2")
            ->assertSet('sessionId', $sessionId)
            ->call('cancelRequest')
            ->assertSet('sessionId', null)
            ->set('input', $this->input)
            ->call('sendRequest')
            ->assertNotSet('sessionId', null)
            ->assertNotSet('sessionId', $sessionId)
            ->assertSet('sequence', 1);
    }

    public function testEachRequestIsRecordedInTheSessionLog()
    {
        Http::fakeSequence()
            ->push(['message' => "Welcome\n1. Balance", 'action' => 'input'])
            ->push(['message' => 'Your balance is GHS 10', 'action' => 'end']);

        $component = Livewire::test(Simulator::class)
            ->set('url', $this->url)
            ->set('method', 'post')
            ->set('network', $this->network)
            ->set('phoneNumber', $this->phoneNumber)
            ->set('aggregator', 'speso')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->set('input', '1')
            ->call('sendRequest');

        $history = $component->get('history');

        $this->assertCount(2, $history);
        $this->assertSame([1, '*721#', "Welcome\n1. Balance", 'open'], [$history[0]['step'], $history[0]['input'], $history[0]['output'], $history[0]['status']]);
        $this->assertSame([2, '1', 'Your balance is GHS 10', 'ended'], [$history[1]['step'], $history[1]['input'], $history[1]['output'], $history[1]['status']]);
        $this->assertIsInt($history[1]['ms']);

        $component->assertSee('Session ended');
    }

    public function testARejectedRequestIsLoggedAsAnErrorAndResetClearsTheLog()
    {
        Livewire::test(Simulator::class)
            ->set('url', 'not a url')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.status', 'error')
            ->assertSet('history.0.step', null)
            ->call('cancelRequest')
            ->assertSet('history', []);
    }

    public function testDismissEndsTheSessionButKeepsTheConnectionSettings()
    {
        Http::fakeSequence()
            ->push(['message' => 'Goodbye', 'action' => 'end'])
            ->push(['message' => 'Welcome back', 'action' => 'input']);

        Livewire::test(Simulator::class)
            ->set('url', $this->url)
            ->set('method', 'post')
            ->set('network', $this->network)
            ->set('phoneNumber', $this->phoneNumber)
            ->set('aggregator', 'speso')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.status', 'ended')
            ->call('dismiss')
            ->assertSet('sessionId', null)
            ->assertSet('sequence', null)
            ->assertSet('output', null)
            ->assertSet('url', $this->url)
            ->assertSet('aggregator', 'speso')
            ->assertCount('history', 1)
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('sequence', 1)
            ->assertCount('history', 1)
            ->assertSet('history.0.output', 'Welcome back');
    }

    public function testEachStepKeepsTheExactRequestAndResponseWithACurlCommand()
    {
        Http::fake(['*' => Http::response(['message' => 'Welcome', 'action' => 'input'], 200)]);

        $component = Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'speso')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSee('Copy as cURL')
            ->assertSee('HTTP 200');

        $exchange = $component->get('history.0.exchange');

        $this->assertSame('POST', $exchange['request']['method']);
        $this->assertSame('https://example.test/ussd', $exchange['request']['url']);
        $this->assertSame('application/json', $exchange['request']['headers']['Content-Type']);
        $this->assertStringContainsString('"msisdn": "233544909090"', $exchange['request']['body']);
        $this->assertSame(200, $exchange['response']['status']);
        $this->assertStringContainsString('"message": "Welcome"', $exchange['response']['body']);
        $this->assertStringStartsWith("curl -X POST 'https://example.test/ussd'", $exchange['curl']);
        $this->assertStringContainsString("-H 'Content-Type: application/json'", $exchange['curl']);
        $this->assertStringContainsString('--data-raw \'{"session_id"', $exchange['curl']);
    }

    public function testAFailingEndpointStillShowsWhatWasSentAndWhatCameBack()
    {
        Http::fake(['*' => Http::response('Server Error', 500)]);

        $component = Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'nalo')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.status', 'error')
            ->assertSee('Request failed');

        $this->assertSame(500, $component->get('history.0.exchange.response.status'));
        $this->assertSame('Server Error', $component->get('history.0.exchange.response.body'));
    }

    public function testARequestThatNeverLeftHasNoInspector()
    {
        Livewire::test(Simulator::class)
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.exchange', null)
            ->assertSee('Not sent')
            ->assertDontSee('Copy as cURL');
    }

    public function testAMessageLongerThanAUssdScreenIsFlagged()
    {
        Http::fake(['*' => Http::response(['message' => str_repeat('a', 200), 'action' => 'input'])]);

        Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'speso')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertCount('history.0.warnings', 1)
            ->assertSee('200 characters. Handsets show only the first 182')
            ->assertSee('200/182');
    }

    public function testAMessageThatFitsOnOneScreenHasNoWarning()
    {
        Http::fake(['*' => Http::response(['message' => str_repeat('a', 182), 'action' => 'input'])]);

        Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'speso')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.warnings', [])
            ->assertSee('182/182');
    }

    public function testAFormBodyIsShownDecodedButCopiedAsSent()
    {
        Http::fake(['*' => Http::response(['MSG' => 'Welcome', 'MSGTYPE' => true])]);

        $component = Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'nalo')
            ->set('input', '*920*28#')
            ->call('sendRequest');

        $this->assertStringContainsString('USERDATA = *920*28', $component->get('history.0.exchange.request.body'));
        $this->assertStringContainsString('USERDATA=%2A920%2A28', $component->get('history.0.exchange.curl'));
    }
}
