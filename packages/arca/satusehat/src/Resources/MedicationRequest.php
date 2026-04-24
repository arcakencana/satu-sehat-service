<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class MedicationRequest extends FhirResource
{
    protected $endpoint = '/MedicationRequest';

    public function payload($data)
    {
        return FhirPayloadMapper::medicationRequest($data);
    }
}
