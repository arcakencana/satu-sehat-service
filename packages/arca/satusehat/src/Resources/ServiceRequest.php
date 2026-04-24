<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class ServiceRequest extends FhirResource
{
    protected $endpoint = '/ServiceRequest';

    public function payload($data)
    {
        return FhirPayloadMapper::serviceRequest($data);
    }
}
