<?php

namespace App\Services\SatuSehat;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FhirClient
{
    public function request($method, $endpoint, $payload = [], $query = [])
    {
        $token = app(TokenService::class)->getToken();

        $url = config('satusehat.base_url') . $endpoint;

        $request = Http::withToken($token)
        ->withHeaders([
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        // handle query (GET / search)
        if (!empty($query)) {
            $request = $request->withOptions([
                'query' => $query
            ]);
        }

        // handle request
        if (strtolower($method) === 'get') {

            $response = $request->get($url);

        } else {

            $response = $request->send($method, $url, [
                'body' => json_encode($payload)
            ]);

        }

        if (!$response->successful()) {
            throw new RuntimeException(json_encode([
                'url' => $url,
                'method' => $method,
                'payload' => $payload,
                'query' => $query,
                'status' => $response->status(),
                'response' => $response->body(),
            ], JSON_UNESCAPED_SLASHES));
        }

        return $response->json();
    }
}
