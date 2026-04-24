<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class CarePlan extends FhirResource
{
    protected $endpoint = '/CarePlan';

    public function payload($data)
    {
        return FhirPayloadMapper::careplan($data);
    }
}
