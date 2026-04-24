<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class MedicationStatement extends FhirResource
{
    protected $endpoint = '/MedicationStatement';

    public function payload($data)
    {
        return FhirPayloadMapper::medicationStatement($data);
    }
}
