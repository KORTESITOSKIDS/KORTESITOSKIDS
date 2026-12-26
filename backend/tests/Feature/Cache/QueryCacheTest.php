<?php

namespace Tests\Feature\Cache;

use App\Support\Cache\QueryCache;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class QueryCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_invalidation_survives_an_unavailable_cache_store(): void
    {
        Exceptions::fake();
        $cache = app(QueryCache::class);

        $this->assertSame(['visible'], $cache->remember('example', 'list', fn () => ['visible']));

        config(['cache.query_store' => 'unavailable']);
        $cache->invalidate('example');
        $this->assertSame(['hidden'], $cache->remember('example', 'list', fn () => ['hidden']));

        config(['cache.query_store' => 'array']);
        $this->assertSame(['hidden'], $cache->remember('example', 'list', fn () => ['hidden']));
        $this->assertSame(['hidden'], $cache->remember('example', 'list', fn () => ['unexpected']));
    }

    public function test_invalidation_is_rolled_back_with_the_database_transaction(): void
    {
        $cache = app(QueryCache::class);
        $cache->remember('example', 'list', fn () => ['original']);
        $versions = Cache::store('query_versions');
        $version = $versions->get('queries:v2:example:version');

        DB::beginTransaction();
        try {
            $cache->invalidate('example');
            $this->assertNotSame($version, $versions->get('queries:v2:example:version'));
        } finally {
            DB::rollBack();
        }

        $this->assertSame($version, $versions->get('queries:v2:example:version'));
        $this->assertSame(['original'], $cache->remember('example', 'list', fn () => ['unexpected']));
    }

    public function test_waiting_for_a_lock_reuses_the_result_created_by_another_request(): void
    {
        $cache = app(QueryCache::class);
        $cache->invalidate('example');
        $version = Cache::store('query_versions')->get('queries:v2:example:version');
        $key = "queries:v2:example:{$version}:list";
        $lock = Mockery::mock(Lock::class);
        $lock->shouldReceive('block')->once()->with(config('cache.query_lock_wait'))->andReturn(true);
        $lock->shouldReceive('release')->once()->andReturn(true);

        $store = Mockery::mock(Repository::class);
        $store->shouldReceive('get')->twice()->with($key)->andReturn(null, ['shared']);
        $store->shouldReceive('lock')->once()->with($key.':lock', config('cache.query_lock_seconds'))->andReturn($lock);
        Cache::extend('test_locked', fn () => $store);
        config([
            'cache.query_store' => 'test_locked',
            'cache.stores.test_locked' => ['driver' => 'test_locked'],
        ]);

        $this->assertSame(['shared'], $cache->remember('example', 'list', fn () => ['unexpected']));
    }

    public function test_a_failed_query_releases_the_lock_and_propagates_its_error(): void
    {
        $cache = app(QueryCache::class);
        $cache->invalidate('example');
        $version = Cache::store('query_versions')->get('queries:v2:example:version');
        $key = "queries:v2:example:{$version}:list:lock";

        try {
            $cache->remember('example', 'list', fn () => throw new RuntimeException('Query failed'));
            $this->fail('The query exception should propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Query failed', $exception->getMessage());
        }

        $lock = Cache::store('array')->lock($key, 30);
        $this->assertTrue($lock->get());
        $lock->release();
        $this->assertSame(['recovered'], $cache->remember('example', 'list', fn () => ['recovered']));
    }
}
