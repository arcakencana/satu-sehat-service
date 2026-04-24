<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class AllergyIntolerance extends FhirResource
{
    protected $endpoint = '/AllergyIntolerance';

    public function payload($data)
    {
        return FhirPayloadMapper::allergyIntolerance($data);
    }
}
