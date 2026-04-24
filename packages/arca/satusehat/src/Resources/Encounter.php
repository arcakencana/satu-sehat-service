<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Encounter extends FhirResource
{
    protected $endpoint = '/Encounter';

    public function payload($data)
    {
        return FhirPayloadMapper::encounter($data);
    }
}
