<?php

namespace Arca\Satusehat\Core;

use Arca\Satusehat\Client\FhirClient;

abstract class FhirResource
{

    protected $endpoint;

    abstract public function payload($data);

    public function send($data)
    {

        // generate payload dari data
        $payload = $this->payload($data);

        $client = app(FhirClient::class);

        return FhirRetry::run(function() use ($client,$payload){

            $response = $client->request(
                'post',
                $this->endpoint,
                $payload
            );

            return FhirResponseParser::id($response);

        });

    }

}