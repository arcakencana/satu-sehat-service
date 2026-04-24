<?php

namespace Tests\Feature;

use Arca\Satusehat\Core\FhirResourceFactory;
use Arca\Satusehat\Resources\AllergyIntolerance;
use Arca\Satusehat\Resources\CarePlan;
use Arca\Satusehat\Resources\ClinicalImpression;
use Arca\Satusehat\Resources\Composition;
use Arca\Satusehat\Resources\Condition;
use Arca\Satusehat\Resources\DiagnosticReport;
use Arca\Satusehat\Resources\Encounter;
use Arca\Satusehat\Resources\EpisodeOfCare;
use Arca\Satusehat\Resources\ImagingStudy;
use Arca\Satusehat\Resources\Immunization;
use Arca\Satusehat\Resources\Medication;
use Arca\Satusehat\Resources\MedicationDispense;
use Arca\Satusehat\Resources\MedicationRequest;
use Arca\Satusehat\Resources\MedicationStatement;
use Arca\Satusehat\Resources\Observation;
use Arca\Satusehat\Resources\Procedure;
use Arca\Satusehat\Resources\QuestionnaireResponse;
use Arca\Satusehat\Resources\ServiceRequest;
use Arca\Satusehat\Resources\Specimen;
use Tests\TestCase;

class SatusehatResourceFactoryTest extends TestCase
{
    public function test_factory_resolves_all_requested_resources(): void
    {
        $expectations = [
            'encounter' => Encounter::class,
            'condition' => Condition::class,
            'observation' => Observation::class,
            'procedure' => Procedure::class,
            'composition' => Composition::class,
            'medication' => Medication::class,
            'medicationRequest' => MedicationRequest::class,
            'medicationDispense' => MedicationDispense::class,
            'allergyIntolerance' => AllergyIntolerance::class,
            'imagingStudy' => ImagingStudy::class,
            'serviceRequest' => ServiceRequest::class,
            'clinicalImpression' => ClinicalImpression::class,
            'immunization' => Immunization::class,
            'questionnaireResponse' => QuestionnaireResponse::class,
            'medicationStatement' => MedicationStatement::class,
            'carePlan' => CarePlan::class,
            'specimen' => Specimen::class,
            'diagnosticReport' => DiagnosticReport::class,
            'episodeOfCare' => EpisodeOfCare::class,
        ];

        foreach ($expectations as $key => $class) {
            $this->assertInstanceOf($class, FhirResourceFactory::make($key));
        }
    }

    public function test_medication_payload_uses_satusehat_identifier_and_code(): void
    {
        $payload = app(Medication::class)->payload([
            'identifier' => 'OBAT-001',
            'code' => '93001001',
            'display' => 'Paracetamol 500 mg tablet',
            'form_code' => 'TAB',
            'form_display' => 'Tablet',
        ]);

        $this->assertSame('Medication', $payload['resourceType']);
        $this->assertSame('OBAT-001', $payload['identifier'][0]['value']);
        $this->assertSame('93001001', $payload['code']['coding'][0]['code']);
        $this->assertSame('TAB', $payload['form']['coding'][0]['code']);
    }

    public function test_composition_payload_contains_author_subject_and_section(): void
    {
        $payload = app(Composition::class)->payload([
            'identifier' => 'RESUME-001',
            'patient' => '100000030009',
            'encounter' => 'enc-001',
            'doctor' => 'N10000001',
            'title' => 'Resume Medis Rawat Jalan',
            'datetime' => '2026-04-23T10:00:00+07:00',
            'section' => [[
                'title' => 'Assessment',
                'text' => [
                    'status' => 'generated',
                    'div' => '<div xmlns="http://www.w3.org/1999/xhtml">Stabil</div>',
                ],
            ]],
        ]);

        $this->assertSame('Composition', $payload['resourceType']);
        $this->assertSame('Patient/100000030009', $payload['subject']['reference']);
        $this->assertSame('Encounter/enc-001', $payload['encounter']['reference']);
        $this->assertSame('Practitioner/N10000001', $payload['author'][0]['reference']);
        $this->assertSame('Assessment', $payload['section'][0]['title']);
    }

    public function test_questionnaire_response_payload_contains_items_and_author(): void
    {
        $payload = app(QuestionnaireResponse::class)->payload([
            'identifier' => 'QR-001',
            'questionnaire' => 'Questionnaire/ANC-REG',
            'patient' => '100000030009',
            'encounter' => 'enc-001',
            'doctor' => 'N10000001',
            'datetime' => '2026-04-23T10:00:00+07:00',
            'item' => [[
                'linkId' => '1',
                'text' => 'Keluhan utama',
                'answer' => [[
                    'valueString' => 'Mual',
                ]],
            ]],
        ]);

        $this->assertSame('QuestionnaireResponse', $payload['resourceType']);
        $this->assertSame('Questionnaire/ANC-REG', $payload['questionnaire']);
        $this->assertSame('Encounter/enc-001', $payload['encounter']['reference']);
        $this->assertSame('Practitioner/N10000001', $payload['author']['reference']);
        $this->assertSame('Mual', $payload['item'][0]['answer'][0]['valueString']);
    }

    public function test_episode_of_care_payload_contains_patient_and_period(): void
    {
        $payload = app(EpisodeOfCare::class)->payload([
            'identifier' => 'EOC-001',
            'patient' => '100000030009',
            'doctor' => 'N10000001',
            'datetime' => '2026-04-23T10:00:00+07:00',
            'end_datetime' => '2026-04-23T11:00:00+07:00',
        ]);

        $this->assertSame('EpisodeOfCare', $payload['resourceType']);
        $this->assertSame('Patient/100000030009', $payload['patient']['reference']);
        $this->assertSame('2026-04-23T10:00:00+07:00', $payload['period']['start']);
        $this->assertSame('Practitioner/N10000001', $payload['careManager']['reference']);
    }
}
