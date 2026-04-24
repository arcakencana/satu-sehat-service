<?php

namespace Arca\Satusehat\Pipeline;

use Arca\Satusehat\Client\FhirClient;
use Arca\Satusehat\Core\FhirBundleBuilder;
use Arca\Satusehat\Core\FhirPayloadMapper;

class SatusehatBundlePipeline
{
    protected function rows($rows): array
    {
        if ($rows === null) {
            return [];
        }

        if ($rows instanceof \Illuminate\Support\Collection) {
            return $rows->all();
        }

        if (is_array($rows)) {
            return array_is_list($rows) ? $rows : [$rows];
        }

        return [$rows];
    }

    public function sync($data)
    {
        $bundle = new FhirBundleBuilder;

        foreach ($this->rows(data_get($data, 'encounter')) as $row) {
            $bundle->add('Encounter', FhirPayloadMapper::encounter((array) $row));
        }

        foreach ($this->rows(data_get($data, 'condition')) as $row) {
            $bundle->add('Condition', FhirPayloadMapper::condition((array) $row));
        }

        foreach ($this->rows(data_get($data, 'observation')) as $row) {
            $bundle->add('Observation', FhirPayloadMapper::observation((array) $row));
        }

        foreach ($this->rows(data_get($data, 'procedure')) as $row) {
            $bundle->add('Procedure', FhirPayloadMapper::procedure((array) $row));
        }

        foreach ($this->rows(data_get($data, 'medication')) as $row) {
            $bundle->add('Medication', FhirPayloadMapper::medication((array) $row));
        }

        foreach ($this->rows(data_get($data, 'medication_request')) as $row) {
            $bundle->add('MedicationRequest', FhirPayloadMapper::medicationRequest((array) $row));
        }

        foreach ($this->rows(data_get($data, 'composition')) as $row) {
            $bundle->add('Composition', FhirPayloadMapper::composition((array) $row));
        }

        foreach ($this->rows(data_get($data, 'care_plan')) as $row) {
            $bundle->add('CarePlan', FhirPayloadMapper::careplan((array) $row));
        }

        if ($bundle->count() === 0) {
            return null;
        }

        return app(FhirClient::class)->transaction($bundle->build());
    }
}
