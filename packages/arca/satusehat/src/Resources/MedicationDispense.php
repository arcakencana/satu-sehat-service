<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class MedicationDispense extends FhirResource
{
    protected $endpoint = '/MedicationDispense';

    public function payload($data)
    {
        return FhirPayloadMapper::medicationDispense($data);
    }
}
