<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class Condition extends FhirResource
{
    protected $endpoint = '/Condition';

    public function payload($data)
    {
        return FhirPayloadMapper::condition($data);
    }
}
