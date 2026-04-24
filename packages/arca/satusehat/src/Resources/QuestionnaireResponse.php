<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class QuestionnaireResponse extends FhirResource
{
    protected $endpoint = '/QuestionnaireResponse';

    public function payload($data)
    {
        return FhirPayloadMapper::questionnaireResponse($data);
    }
}
