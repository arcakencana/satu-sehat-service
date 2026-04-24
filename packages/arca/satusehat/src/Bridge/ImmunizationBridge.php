<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class ImmunizationBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'code' => data_get($row, 'code', data_get($row, 'id_vaccine')),
            'display' => data_get($row, 'display', data_get($row, 'vaccine_name')),
            'system' => data_get($row, 'system', 'http://hl7.org/fhir/sid/cvx'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient'] || !$data['code']) {
            return null;
        }

        return Satusehat::send('immunization', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
