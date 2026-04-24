<?php

namespace Arca\Satusehat\Core;

class FhirResponseParser
{

    public static function id($response)
    {

        return $response['id'] ?? null;

    }

    public static function outcome($response)
    {

        return $response['issue'] ?? null;

    }

}