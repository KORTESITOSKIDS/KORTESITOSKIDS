<?php

namespace Tests\Feature\Api;

use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApiErrorsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->get('/api/test/csrf', fn () => throw new TokenMismatchException);
        Route::middleware('api')->get('/api/test/too-large', fn () => throw new PostTooLargeException);
        Route::middleware('api')->get('/api/test/maintenance', fn () => abort(503));
        Route::middleware('api')->get('/api/test/crash', fn () => throw new RuntimeException('secret database detail'));
    }

    public function test_unknown_route_answers_404(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'No encontramos lo que buscas.', 'code' => 404]);
    }

    public function test_wrong_method_answers_404(): void
    {
        $this->putJson('/api/auth/session')
            ->assertNotFound()
            ->assertJsonPath('code', 404);
    }

    public function test_expired_csrf_answers_419(): void
    {
        $this->getJson('/api/test/csrf')
            ->assertStatus(419)
            ->assertJsonPath('code', 419)
            ->assertJsonPath('message', 'Tu sesión expiró. Intenta de nuevo.');
    }

    public function test_too_large_upload_answers_413(): void
    {
        $this->getJson('/api/test/too-large')
            ->assertStatus(413)
            ->assertJsonPath('message', 'El archivo es demasiado grande.');
    }

    public function test_maintenance_answers_503(): void
    {
        $this->getJson('/api/test/maintenance')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Estamos en mantenimiento. Vuelve en unos minutos.');
    }

    public function test_unexpected_error_hides_the_technical_detail(): void
    {
        $this->getJson('/api/test/crash')
            ->assertInternalServerError()
            ->assertExactJson(['success' => false, 'message' => 'Ocurrió un error inesperado.', 'code' => 500])
            ->assertDontSee('secret database detail');
    }
}
