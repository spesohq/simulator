<?php

namespace Tests\Feature\View;

use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function testHomeViewHasLivewireSimulatorComponent()
    {
        $response = $this->get('/');

        $response->assertOk();

        $response->assertSeeLivewire('simulator');
    }

    public function testStaticWordsAreDesplayed()
    {
        $response = $this->get('/');

        $response->assertSee('USSD');

        $response->assertSee('Simulator');

        $response->assertSee('Speso');
    }

    public function testOnlyExternalNavigationLinksOpenInANewTabWhenServedOverHttps()
    {
        $this->app['url']->forceScheme('https');

        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/<nav[^>]*aria-label="Main".*?<\/nav>/s', $html, $nav);

        preg_match_all('/<a href="([^"]+)"[^>]*target="_blank"/', $nav[0][0], $newTab);

        $this->assertSame(['https://docs.speso.co', 'https://github.com/spesohq/simulator'], $newTab[1]);
    }
}
