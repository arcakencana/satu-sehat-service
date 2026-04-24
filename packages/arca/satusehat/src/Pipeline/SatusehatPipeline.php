<?php

namespace Arca\Satusehat\Pipeline;

use Arca\Satusehat\Bridge\BridgeManager;

class SatusehatPipeline
{
    protected function firstAvailable($data, array $keys)
    {
        foreach ($keys as $key) {
            $value = data_get($data, $key);

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    public function sync($data)
    {
        $bridge = app(BridgeManager::class);

        $bridge->episodeOfCare($this->firstAvailable($data, ['episode_of_care', 'episodeOfCare']));
        $bridge->encounter($this->firstAvailable($data, ['encounter', 'encounters']));
        $bridge->condition($this->firstAvailable($data, ['condition', 'conditions']));
        $bridge->observation($this->firstAvailable($data, ['observation', 'observations']));
        $bridge->procedure($this->firstAvailable($data, ['procedure', 'procedures']));
        $bridge->clinicalImpression($this->firstAvailable($data, ['clinical_impression', 'clinicalImpression', 'clinical_impressions']));
        $bridge->carePlan($this->firstAvailable($data, ['care_plan', 'carePlan', 'care_plans']));
        $bridge->allergyIntolerance($this->firstAvailable($data, ['allergy_intolerance', 'allergyIntolerance', 'allergies']));
        $bridge->medication($this->firstAvailable($data, ['medication', 'medications']));
        $bridge->medicationRequest($this->firstAvailable($data, ['medication_request', 'medicationRequest', 'medication_requests']));
        $bridge->medicationDispense($this->firstAvailable($data, ['medication_dispense', 'medicationDispense', 'medication_dispenses']));
        $bridge->medicationStatement($this->firstAvailable($data, ['medication_statement', 'medicationStatement', 'medication_statements']));
        $bridge->immunization($this->firstAvailable($data, ['immunization', 'immunizations']));
        $bridge->labServiceRequest($this->firstAvailable($data, ['lab_service_request', 'labServiceRequest', 'lab_service_requests']));
        $bridge->labSpecimen($this->firstAvailable($data, ['specimen', 'specimens', 'lab_specimen', 'labSpecimen']));
        $bridge->labObservation($this->firstAvailable($data, ['lab_observation', 'labObservation', 'lab_observations']));
        $bridge->labDiagnosticReport($this->firstAvailable($data, ['diagnostic_report', 'diagnosticReport', 'lab_diagnostic_report']));
        $bridge->radiologyServiceRequest($this->firstAvailable($data, ['radiology_service_request', 'radiologyServiceRequest']));
        $bridge->radiologyImagingStudy($this->firstAvailable($data, ['imaging_study', 'imagingStudy', 'radiology_imaging_study']));
        $bridge->radiologyObservation($this->firstAvailable($data, ['radiology_observation', 'radiologyObservation']));
        $bridge->radiologyDiagnosticReport($this->firstAvailable($data, ['radiology_diagnostic_report', 'radiologyDiagnosticReport']));
        $bridge->composition($this->firstAvailable($data, ['composition', 'compositions']));
        $bridge->questionnaireResponse($this->firstAvailable($data, ['questionnaire_response', 'questionnaireResponse', 'questionnaire_responses']));
    }
}
