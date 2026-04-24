<?php

namespace Arca\Satusehat\Resources;

use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Core\FhirResource;

class DiagnosticReport extends FhirResource
{
    protected $endpoint = '/DiagnosticReport';

    public function payload($data)
    {
        return FhirPayloadMapper::diagnosticReport($data);
    }
}
