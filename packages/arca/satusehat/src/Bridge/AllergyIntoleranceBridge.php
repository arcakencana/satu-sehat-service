<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class AllergyIntoleranceBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'allergy_id'),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'code' => data_get($row, 'code'),
            'display' => data_get($row, 'display'),
            'system' => data_get($row, 'system', 'http://snomed.info/sct'),
            'manifestation_code' => data_get($row, 'manifestation_code'),
            'manifestation_display' => data_get($row, 'manifestation_display'),
            'datetime' => data_get($row, 'datetime'),
            'note' => data_get($row, 'note'),
        ];

        if (!$data['patient'] || !$data['code']) {
            return null;
        }

        return Satusehat::send('allergyintolerance', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
