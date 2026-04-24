<?php

namespace Arca\Satusehat\Core;

use Illuminate\Support\Facades\Log;

class FhirLogger
{

    public static function request($endpoint,$payload)
    {

        Log::info('SATUSEHAT REQUEST',[
            'endpoint'=>$endpoint,
            'payload'=>$payload
        ]);

    }

    public static function response($response)
    {

        Log::info('SATUSEHAT RESPONSE',$response);

    }

}