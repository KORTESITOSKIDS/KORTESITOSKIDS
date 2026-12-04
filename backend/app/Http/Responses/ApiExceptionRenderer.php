<?php

namespace App\Http\Responses;

use App\Exceptions\ApiException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Throwable;

class ApiExceptionRenderer
{
    private const MESSAGES = [
        401 => 'Inicia sesión para continuar.',
        403 => 'No tienes permiso para esto.',
        404 => 'No encontramos lo que buscas.',
        409 => 'Ya existe un registro con esos datos.',
        413 => 'El archivo es demasiado grande.',
        419 => 'Tu sesión expiró. Intenta de nuevo.',
        429 => 'Demasiados intentos. Espera un momento e inténtalo de nuevo.',
        500 => 'Ocurrió un error inesperado.',
        503 => 'Estamos en mantenimiento. Vuelve en unos minutos.',
    ];

    public static function render(Throwable $e): Response
    {
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        if ($e instanceof ValidationException) {
            return ApiResponse::error($e->validator->errors()->first(), 422, $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error(self::MESSAGES[401], 401);
        }

        if ($e instanceof ApiException) {
            return ApiResponse::error($e->getMessage(), $e->getStatusCode());
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return ApiResponse::error(self::MESSAGES[404], 404);
        }

        if ($e instanceof HttpExceptionInterface) {
            $code = $e->getStatusCode();

            return ApiResponse::error(self::MESSAGES[$code] ?? self::MESSAGES[500], $code, headers: $e->getHeaders());
        }

        return ApiResponse::error(self::MESSAGES[500], 500);
    }
}
