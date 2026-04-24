<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Procedure extends FhirResource
{
    protected $endpoint = '/Procedure';

    public function payload($data)
    {
        return FhirPayloadMapper::procedure($data);
    }
}
