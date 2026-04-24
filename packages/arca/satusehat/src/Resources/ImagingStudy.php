<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class ImagingStudy extends FhirResource
{
    protected $endpoint = '/ImagingStudy';

    public function payload($data)
    {
        return FhirPayloadMapper::imagingStudy($data);
    }
}
