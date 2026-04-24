<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Medication extends FhirResource
{
    protected $endpoint = '/Medication';

    public function payload($data)
    {
        return FhirPayloadMapper::medication($data);
    }
}
