<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Composition extends FhirResource
{
    protected $endpoint = '/Composition';

    public function payload($data)
    {
        return FhirPayloadMapper::composition($data);
    }
}
