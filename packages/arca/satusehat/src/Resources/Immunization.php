<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Immunization extends FhirResource
{
    protected $endpoint = '/Immunization';

    public function payload($data)
    {
        return FhirPayloadMapper::immunization($data);
    }
}
