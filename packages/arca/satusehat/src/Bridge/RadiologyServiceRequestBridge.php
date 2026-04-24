<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class RadiologyServiceRequestBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'noorder'),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'code', '363680008'),
            'display' => data_get($row, 'display', 'Radiology procedure'),
            'system' => data_get($row, 'system', 'http://snomed.info/sct'),
            'datetime' => data_get($row, 'datetime'),
            'doctor' => data_get($row, 'doctor_ihs'),
        ];

        if (!$data['patient'] || !$data['encounter']) {
            return null;
        }

        return Satusehat::send('servicerequest', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
