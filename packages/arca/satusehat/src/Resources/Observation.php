<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Observation extends FhirResource
{
    protected $endpoint = '/Observation';

    public function payload($data)
    {
        return FhirPayloadMapper::observation($data);
    }
}
