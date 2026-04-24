<?php

namespace App\Services\SatuSehat;

use RuntimeException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class TokenService
{

    public function getToken()
    {

        if(Cache::has('satusehat_token')){
            return Cache::get('satusehat_token');
        }

        $body = http_build_query([
            'client_id'     => trim(config('satusehat.client_id')),
            'client_secret' => trim(config('satusehat.client_secret')),
        ]);

        $response = Http::withHeaders([
            'Content-Type' => 'application/x-www-form-urlencoded'
        ])
        ->withBody($body, 'application/x-www-form-urlencoded')
        ->post(
            config('satusehat.auth_url').'?grant_type=client_credentials'
        );

        if(!$response->successful()){
            throw new RuntimeException('SATUSEHAT token error: '.$response->body());
        }

        $token = $response['access_token'];

        Cache::put('satusehat_token',$token,3300);

        return $token;

    }

}
