<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Operación exitosa.',
        int $code = 200,
        ?array $meta = null,
    ): JsonResponse {
        $body = ['success' => true, 'message' => $message, 'code' => $code];

        if ($data !== null) {
            $body['data'] = $data;
        }

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $code);
    }

    public static function conditionalSuccess(
        Request $request,
        mixed $data = null,
        string $message = 'Operación exitosa.',
        ?array $meta = null,
    ): JsonResponse {
        $response = self::success($data, $message, meta: $meta);
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->setEtag(hash('sha256', $response->getContent()), weak: true);
        $response->isNotModified($request);

        return $response;
    }

    public static function error(string $message, int $code, ?array $errors = null, array $headers = []): JsonResponse
    {
        $body = ['success' => false, 'message' => $message, 'code' => $code];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $code, $headers);
    }
}
