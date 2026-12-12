<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    private const PROXY_IP = '10.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test/client', fn (Request $request) => [
            'ip' => $request->ip(),
            'secure' => $request->secure(),
        ]);
    }

    public function test_without_a_proxy_it_uses_the_connection_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '181.10.0.1'])
            ->get('/test/client')
            ->assertJson(['ip' => '181.10.0.1', 'secure' => false]);
    }

    public function test_two_visitors_behind_the_same_proxy_get_their_own_ip(): void
    {
        $this->fromProxy('181.10.0.1')->get('/test/client')->assertJson(['ip' => '181.10.0.1']);
        $this->fromProxy('181.20.0.2')->get('/test/client')->assertJson(['ip' => '181.20.0.2']);
    }

    public function test_a_fake_forwarded_ip_from_the_visitor_is_ignored(): void
    {
        $this->fromProxy('1.2.3.4, 181.10.0.1')
            ->get('/test/client')
            ->assertJson(['ip' => '181.10.0.1']);
    }

    public function test_it_knows_the_visit_came_over_https(): void
    {
        $this->fromProxy('181.10.0.1')
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('/test/client')
            ->assertJson(['secure' => true]);
    }

    private function fromProxy(string $forwardedFor): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => self::PROXY_IP])
            ->withHeader('X-Forwarded-For', $forwardedFor);
    }
}
