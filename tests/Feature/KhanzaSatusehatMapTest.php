<?php

namespace Tests\Feature;

use App\Support\KhanzaSatusehatMap;
use Tests\TestCase;

class KhanzaSatusehatMapTest extends TestCase
{
    public function test_mapping_template_contains_all_requested_resources(): void
    {
        $expected = [
            'encounter',
            'condition',
            'observation',
            'procedure',
            'composition',
            'medication',
            'medication_request',
            'medication_dispense',
            'allergy_intolerance',
            'imaging_study',
            'service_request',
            'clinical_impression',
            'immunization',
            'questionnaire_response',
            'medication_statement',
            'care_plan',
            'specimen',
            'diagnostic_report',
            'episode_of_care',
        ];

        $resources = KhanzaSatusehatMap::all();

        foreach ($expected as $resource) {
            $this->assertArrayHasKey($resource, $resources);
        }
    }

    public function test_observation_template_contains_expected_variants(): void
    {
        $resource = KhanzaSatusehatMap::resource('observation');

        $this->assertArrayHasKey('vital_sign', $resource['variants']);
        $this->assertArrayHasKey('laboratory', $resource['variants']);
        $this->assertArrayHasKey('radiology', $resource['variants']);
    }

    public function test_service_request_variant_can_be_read_from_helper(): void
    {
        $variant = KhanzaSatusehatMap::variant('service_request', 'laboratory');

        $this->assertSame('laboratory', $variant['name']);
        $this->assertArrayHasKey('source', $variant);
        $this->assertArrayHasKey('tracker', $variant);
        $this->assertArrayHasKey('payload', $variant);
    }
}
