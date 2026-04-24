<?php

namespace Arca\Satusehat\Client;

use Illuminate\Support\Facades\Http;
use Arca\Satusehat\Core\FhirLogger;

class FhirClient
{

    public function request($method,$endpoint,$payload=[])
    {

        $token = app(TokenService::class)->getToken();

        FhirLogger::request($endpoint,$payload);

        $response = Http::withHeaders([

            'Authorization'=>'Bearer '.$token,
            'Content-Type'=>'application/json'

        ])
        ->timeout(30)
        ->retry(0,0)
        ->send(
            $method,
            config('satusehat.base_url').$endpoint,
            [
                'json'=>$payload
            ]
        );

        $body = $response->json() ?? $response->body();

        FhirLogger::response($body);

        if(!$response->successful()){

            throw new \Exception($response->body());

        }

        return $response->json();

    }

    public function transaction($bundle)
    {

        $token = app(TokenService::class)->getToken();

        $response = Http::withHeaders([

            'Authorization'=>'Bearer '.$token,
            'Content-Type'=>'application/json'

        ])->post(

            config('satusehat.base_url'),

            $bundle

        );

        if(!$response->successful()){

            throw new \Exception($response->body());

        }

        return $response->json();

    }

}