<?php

namespace Arca\Satusehat\Client;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class TokenService
{

    public function getToken()
    {

        if(Cache::has('satusehat_token')){

            return Cache::get('satusehat_token');

        }

        $response = Http::asForm()->post(

            config('satusehat.auth_url'),

            [
                'client_id' => config('satusehat.client_id'),
                'client_secret' => config('satusehat.client_secret'),
                'grant_type' => 'client_credentials'
            ]

        );

        if(!$response->successful()){

            throw new \Exception('SATUSEHAT Token Error: '.$response->body());

        }

        $json = $response->json();

        $token = $json['access_token'];

        $expires = $json['expires_in'] ?? 3600;

        Cache::put('satusehat_token',$token,$expires-60);

        return $token;

    }

}