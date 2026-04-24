<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class ObservationBridge
{
    public function vital($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'code', '8310-5'),
            'display' => data_get($row, 'display', 'Body temperature'),
            'system' => data_get($row, 'system', 'http://loinc.org'),
            'value' => data_get($row, 'value', data_get($row, 'suhu')),
            'unit' => data_get($row, 'unit', 'Cel'),
            'datetime' => data_get($row, 'datetime'),
            'doctor' => data_get($row, 'doctor_ihs'),
        ];

        if (!$data['patient'] || $data['value'] === null || $data['value'] === '') {
            return null;
        }

        return Satusehat::send('observation', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
