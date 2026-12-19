<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Simulator;
use App\Simulator\CustomAggregator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class SimulatorToolsTest extends TestCase
{
    public function testCustomHeadersAreSentWithEveryRequest()
    {
        Http::fake(['*' => Http::response(['message' => 'Hi', 'action' => 'input'])]);

        $this->connected()
            ->call('addHeader')
            ->set('headers.0.name', 'Authorization')
            ->set('headers.0.value', 'Bearer test-key')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('history.0.exchange.request.headers.Authorization', 'Bearer test-key');

        Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer test-key']);
    }

    public function testHeadersWithInvalidNamesAreDropped()
    {
        Http::fake(['*' => Http::response(['message' => 'Hi', 'action' => 'input'])]);

        $this->connected()
            ->set('headers', [
                ['name' => 'Bad Header', 'value' => 'x'],
                ['name' => 'X-Good', 'value' => "line\r\nbreak"],
            ])
            ->set('input', '*721#')
            ->call('sendRequest');

        Http::assertSent(fn (Request $request) => ! $request->hasHeader('Bad Header')
            && $request->header('X-Good') === ['linebreak']);
    }

    public function testACustomAggregatorShapesTheRequestAndReadsTheReplyFromItsConfig()
    {
        Http::fake(['*' => Http::response(['data' => ['text' => 'Pick one', 'state' => 'CONTINUE']])]);

        $this->connected()
            ->set('aggregator', 'custom')
            ->set('custom', [
                ...CustomAggregator::DEFAULTS,
                'session_field' => 'sid',
                'phone_field' => 'phone',
                'phone_format' => 'plus',
                'network_field' => '',
                'input_field' => 'ussd',
                'start_field' => 'isNew',
                'message_field' => 'data.text',
                'action_field' => 'data.state',
                'continue_value' => 'continue',
            ])
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('output', 'Pick one')
            ->assertSet('history.0.status', 'open');

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return $data['phone'] === '+233544909090'
                && $data['ussd'] === '*721'
                && $data['isNew'] === true
                && isset($data['sid'])
                && ! array_key_exists('network', $data)
                && $request->isJson();
        });
    }

    public function testACustomAggregatorCanReadPlainTextReplies()
    {
        Http::fake(['*' => Http::response('END Goodbye')]);

        $this->connected()
            ->set('aggregator', 'custom')
            ->set('custom.response', 'text')
            ->set('custom.body', 'form')
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSet('output', 'Goodbye')
            ->assertSet('history.0.status', 'ended');

        Http::assertSent(fn (Request $request) => $request->isForm());
    }

    public function testACustomConfigIgnoresUnknownKeysAndInvalidChoices()
    {
        $config = CustomAggregator::sanitize([
            'session_field' => 'sid',
            'phone_format' => 'shouty',
            'evil' => 'x',
            'body' => ['form'],
        ]);

        $this->assertSame('sid', $config['session_field']);
        $this->assertSame('international', $config['phone_format']);
        $this->assertSame('json', $config['body']);
        $this->assertArrayNotHasKey('evil', $config);
    }

    public function testExpiringAWaitingSessionEndsItWithATimeoutEntry()
    {
        Http::fake(['*' => Http::response(['message' => 'Menu', 'action' => 'input'])]);

        $this->connected()
            ->set('timeout', 30)
            ->set('input', '*721#')
            ->call('sendRequest')
            ->call('expire')
            ->assertSet('output', 'Session timed out')
            ->assertSet('history.1.status', 'timeout')
            ->assertSee('Timed out')
            ->assertSee('No reply within 30 s');
    }

    public function testExpireDoesNothingWhenTheTimeoutIsOff()
    {
        Http::fake(['*' => Http::response(['message' => 'Menu', 'action' => 'input'])]);

        $this->connected()
            ->set('input', '*721#')
            ->call('sendRequest')
            ->call('expire')
            ->assertCount('history', 1)
            ->assertSet('output', 'Menu');
    }

    public function testTheCountdownShowsOnlyWhileTheSessionWaitsForAReply()
    {
        Http::fake(['*' => Http::response(['message' => 'Menu', 'action' => 'input'])]);

        $this->connected()
            ->set('timeout', 20)
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSee('Session ends in')
            ->assertSee('0:20');
    }

    public function testReplayRunsTheSavedPathAndFlagsChangedReplies()
    {
        Http::fakeSequence()
            ->push(['message' => 'Welcome', 'action' => 'input'])
            ->push(['message' => 'Balance is 10', 'action' => 'end']);

        $this->connected()
            ->call('replay', 'Balance check', [
                ['input' => '*721#', 'output' => 'Welcome'],
                ['input' => '1', 'output' => 'Balance is 5'],
            ])
            ->assertCount('history', 2)
            ->assertSet('history.1.expected', 'Balance is 5')
            ->assertSet('replayResult.changed', 1)
            ->assertSet('replayResult.stopped', false)
            ->assertSee('1 of 2 steps changed')
            ->assertSee('Saved reply')
            ->assertSee('Matches');
    }

    public function testReplayStopsWhenTheSessionEndsEarly()
    {
        Http::fake(['*' => Http::response(['message' => 'Closed', 'action' => 'end'])]);

        $this->connected()
            ->call('replay', 'Long path', [
                ['input' => '*721#', 'output' => 'Welcome'],
                ['input' => '1', 'output' => 'Menu'],
                ['input' => '2', 'output' => 'Done'],
            ])
            ->assertCount('history', 1)
            ->assertSet('replayResult.ran', 1)
            ->assertSet('replayResult.stopped', true)
            ->assertSee('The session ended after step 1 of 3');

        Http::assertSentCount(1);
    }

    public function testAReplayWhereEveryReplyMatchesPasses()
    {
        Http::fake(['*' => Http::response(['message' => 'Welcome', 'action' => 'end'])]);

        $this->connected()
            ->call('replay', 'Smoke', [['input' => '*721#', 'output' => 'Welcome']])
            ->assertSet('replayResult.changed', 0)
            ->assertSee('all 1 step matched');
    }

    public function testReplayIgnoresMalformedStepsAndCapsTheirNumber()
    {
        Http::fake(['*' => Http::response(['message' => 'Again', 'action' => 'input'])]);

        $steps = [['output' => 'no input'], 'junk', ...array_fill(0, 40, ['input' => '1', 'output' => 'Again'])];

        $this->connected()
            ->call('replay', 'Many', $steps)
            ->assertSet('replayResult.total', Simulator::MAX_REPLAY_STEPS);

        Http::assertSentCount(Simulator::MAX_REPLAY_STEPS);
    }

    public function testApplyingASavedSetupKeepsOnlyKnownValues()
    {
        Livewire::test(Simulator::class)
            ->call('applySetup', [
                'url' => 'https://saved.test/ussd',
                'method' => 'delete',
                'network' => 'telecel',
                'phoneNumber' => '0201234567',
                'aggregator' => 'custom',
                'custom' => ['session_field' => 'sid'],
                'timeout' => 45,
                'headers' => [['name' => 'X-Key', 'value' => 'abc']],
                'extra' => 'ignored',
            ])
            ->assertSet('url', 'https://saved.test/ussd')
            ->assertSet('method', null)
            ->assertSet('network', 'telecel')
            ->assertSet('phoneNumber', '0201234567')
            ->assertSet('aggregator', 'custom')
            ->assertSet('custom.session_field', 'sid')
            ->assertSet('timeout', 0)
            ->assertSet('headers', [['name' => 'X-Key', 'value' => 'abc']]);
    }

    public function testTheShareLinkCarriesTheSetupButNotTheHeaders()
    {
        Http::fake(['*' => Http::response(['message' => 'Hi', 'action' => 'input'])]);

        $component = $this->connected()
            ->set('timeout', 60)
            ->set('headers', [['name' => 'Authorization', 'value' => 'secret']])
            ->set('input', '*721#')
            ->call('sendRequest');

        $link = $component->instance()->shareUrl();

        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        $this->assertSame('https://example.test/ussd', $query['url']);
        $this->assertSame('*721#', $query['ussd']);
        $this->assertSame('60', $query['timeout']);
        $this->assertStringNotContainsString('secret', $link);
    }

    public function testAShareLinkRestoresACustomAggregator()
    {
        $custom = json_encode([...CustomAggregator::DEFAULTS, 'session_field' => 'sid']);

        $this->get('/?aggregator=custom&timeout=20&custom='.urlencode($custom))
            ->assertOk();

        Livewire::withQueryParams(['aggregator' => 'custom', 'timeout' => '20', 'custom' => $custom])
            ->test(Simulator::class)
            ->assertSet('custom.session_field', 'sid')
            ->assertSet('timeout', 20);
    }

    public function testTheSessionCanBeExportedAsJson()
    {
        Http::fake(['*' => Http::response(['message' => 'Welcome', 'action' => 'end'])]);

        $component = $this->connected()
            ->set('headers', [['name' => 'Authorization', 'value' => 'secret']])
            ->set('input', '*721#')
            ->call('sendRequest');

        $sessionId = $component->get('sessionId');

        $component->call('export', 'json')
            ->assertFileDownloaded("ussd-session-{$sessionId}.json");

        ob_start();
        $component->instance()->export('json')->sendContent();
        $export = json_decode(ob_get_clean(), true);

        $this->assertSame('https://example.test/ussd', $export['connection']['url']);
        $this->assertSame('Welcome', $export['steps'][0]['output']);
        $this->assertStringNotContainsString('secret', json_encode($export));
    }

    public function testTheSessionCanBeExportedAsMarkdown()
    {
        Http::fake(['*' => Http::response(['message' => 'Welcome', 'action' => 'end'])]);

        $component = $this->connected()
            ->set('input', '*721#')
            ->call('sendRequest');

        ob_start();
        $component->instance()->export('markdown')->sendContent();
        $markdown = ob_get_clean();

        $this->assertStringContainsString('# USSD session '.$component->get('sessionId'), $markdown);
        $this->assertStringContainsString('**Sent:** `*721#`', $markdown);
        $this->assertStringContainsString("```\nWelcome\n```", $markdown);
    }

    public function testALongReplyIsCutOnThePhoneLikeAHandsetWould()
    {
        Http::fake(['*' => Http::response(['message' => str_repeat('a', 180).'TAIL', 'action' => 'input'])]);

        $this->connected()
            ->set('input', '*721#')
            ->call('sendRequest')
            ->assertSee('Cut at 182 of 184 characters');
    }

    public function testWhileAnAlertIsOpenTheDialerShowsNoTextButTheKeypadStays()
    {
        Http::fake(['*' => Http::response(['message' => 'Menu', 'action' => 'input'])]);

        $component = $this->connected()
            ->set('input', '*721#')
            ->call('sendRequest')
            ->set('input', '42');

        $html = $component->html();

        $this->assertStringNotContainsString('id="dialer-input"', $html);
        $this->assertStringContainsString('aria-label="5"', $html);

        $component->call('dismiss');

        $this->assertStringContainsString('id="dialer-input"', $component->html());
    }

    protected function connected(): Testable
    {
        return Livewire::test(Simulator::class)
            ->set('url', 'https://example.test/ussd')
            ->set('method', 'post')
            ->set('network', 'mtn')
            ->set('phoneNumber', '0544909090')
            ->set('aggregator', 'speso');
    }
}
