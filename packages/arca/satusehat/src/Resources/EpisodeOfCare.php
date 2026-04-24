<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class EpisodeOfCare extends FhirResource
{
    protected $endpoint = '/EpisodeOfCare';

    public function payload($data)
    {
        return FhirPayloadMapper::episodeOfCare($data);
    }
}
