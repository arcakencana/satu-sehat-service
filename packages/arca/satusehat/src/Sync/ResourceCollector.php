<?php

namespace Arca\Satusehat\Sync;

class ResourceCollector
{
    public function collect($no_rawat): array
    {
        return [
            'episode_of_care' => $this->episodeOfCare($no_rawat),
            'encounter' => $this->encounter($no_rawat),
            'condition' => $this->condition($no_rawat),
            'observation' => $this->observation($no_rawat),
            'procedure' => $this->procedure($no_rawat),
            'clinical_impression' => $this->clinicalImpression($no_rawat),
            'care_plan' => $this->carePlan($no_rawat),
            'allergy_intolerance' => $this->allergyIntolerance($no_rawat),
            'medication' => $this->medication($no_rawat),
            'medication_request' => $this->medicationRequest($no_rawat),
            'medication_dispense' => $this->medicationDispense($no_rawat),
            'medication_statement' => $this->medicationStatement($no_rawat),
            'immunization' => $this->immunization($no_rawat),
            'lab_service_request' => $this->labServiceRequest($no_rawat),
            'specimen' => $this->specimen($no_rawat),
            'lab_observation' => $this->labObservation($no_rawat),
            'diagnostic_report' => $this->diagnosticReport($no_rawat),
            'radiology_service_request' => $this->radiologyServiceRequest($no_rawat),
            'imaging_study' => $this->imagingStudy($no_rawat),
            'radiology_observation' => $this->radiologyObservation($no_rawat),
            'radiology_diagnostic_report' => $this->radiologyDiagnosticReport($no_rawat),
            'composition' => $this->composition($no_rawat),
            'questionnaire_response' => $this->questionnaireResponse($no_rawat),
        ];
    }

    protected function episodeOfCare($no_rawat): array
    {
        return [];
    }

    protected function encounter($no_rawat): array
    {
        return [];
    }

    protected function condition($no_rawat): array
    {
        return [];
    }

    protected function observation($no_rawat): array
    {
        return [];
    }

    protected function procedure($no_rawat): array
    {
        return [];
    }

    protected function clinicalImpression($no_rawat): array
    {
        return [];
    }

    protected function carePlan($no_rawat): array
    {
        return [];
    }

    protected function allergyIntolerance($no_rawat): array
    {
        return [];
    }

    protected function medication($no_rawat): array
    {
        return [];
    }

    protected function medicationRequest($no_rawat): array
    {
        return [];
    }

    protected function medicationDispense($no_rawat): array
    {
        return [];
    }

    protected function medicationStatement($no_rawat): array
    {
        return [];
    }

    protected function immunization($no_rawat): array
    {
        return [];
    }

    protected function labServiceRequest($no_rawat): array
    {
        return [];
    }

    protected function specimen($no_rawat): array
    {
        return [];
    }

    protected function labObservation($no_rawat): array
    {
        return [];
    }

    protected function diagnosticReport($no_rawat): array
    {
        return [];
    }

    protected function radiologyServiceRequest($no_rawat): array
    {
        return [];
    }

    protected function imagingStudy($no_rawat): array
    {
        return [];
    }

    protected function radiologyObservation($no_rawat): array
    {
        return [];
    }

    protected function radiologyDiagnosticReport($no_rawat): array
    {
        return [];
    }

    protected function composition($no_rawat): array
    {
        return [];
    }

    protected function questionnaireResponse($no_rawat): array
    {
        return [];
    }
}
