<?php

namespace Arca\Satusehat\Core;

class FhirResourceFactory
{
    protected static $map = [
        'encounter' => \Arca\Satusehat\Resources\Encounter::class,
        'condition' => \Arca\Satusehat\Resources\Condition::class,
        'observation' => \Arca\Satusehat\Resources\Observation::class,
        'procedure' => \Arca\Satusehat\Resources\Procedure::class,
        'composition' => \Arca\Satusehat\Resources\Composition::class,
        'medication' => \Arca\Satusehat\Resources\Medication::class,
        'medicationrequest' => \Arca\Satusehat\Resources\MedicationRequest::class,
        'medicationdispense' => \Arca\Satusehat\Resources\MedicationDispense::class,
        'allergyintolerance' => \Arca\Satusehat\Resources\AllergyIntolerance::class,
        'imagingstudy' => \Arca\Satusehat\Resources\ImagingStudy::class,
        'servicerequest' => \Arca\Satusehat\Resources\ServiceRequest::class,
        'clinicalimpression' => \Arca\Satusehat\Resources\ClinicalImpression::class,
        'immunization' => \Arca\Satusehat\Resources\Immunization::class,
        'questionnaireresponse' => \Arca\Satusehat\Resources\QuestionnaireResponse::class,
        'medicationstatement' => \Arca\Satusehat\Resources\MedicationStatement::class,
        'careplan' => \Arca\Satusehat\Resources\CarePlan::class,
        'specimen' => \Arca\Satusehat\Resources\Specimen::class,
        'diagnosticreport' => \Arca\Satusehat\Resources\DiagnosticReport::class,
        'episodeofcare' => \Arca\Satusehat\Resources\EpisodeOfCare::class,
    ];

    public static function make($type)
    {
        $type = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $type));

        if (!isset(self::$map[$type])) {
            throw new \Exception("Resource {$type} not found");
        }

        return app(self::$map[$type]);
    }
}
