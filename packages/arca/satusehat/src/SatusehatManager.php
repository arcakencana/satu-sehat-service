<?php

namespace Arca\Satusehat;

use Arca\Satusehat\Core\FhirResourceFactory;
use Arca\Satusehat\Jobs\SatusehatSendJob;

class SatusehatManager
{

    public function send($resource,$data)
    {

        $service = FhirResourceFactory::make($resource);

        return $service->send($data);

    }

    public function queue($resource,$data)
    {

        dispatch(new SatusehatSendJob($resource,$data));

    }

}