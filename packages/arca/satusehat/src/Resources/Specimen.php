<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Specimen extends FhirResource
{
    protected $endpoint = '/Specimen';

    public function payload($data)
    {
        return FhirPayloadMapper::specimen($data);
    }
}
