<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class ClinicalImpression extends FhirResource
{
    protected $endpoint = '/ClinicalImpression';

    public function payload($data)
    {
        return FhirPayloadMapper::clinicalImpression($data);
    }
}
