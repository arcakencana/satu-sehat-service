<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class EncounterBridge
{
    public function send($row)
    {
        $data = [
            'no_rawat' => data_get($row, 'no_rawat'),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'doctor_display' => data_get($row, 'doctor_name'),
            'location' => data_get($row, 'location_id'),
            'location_display' => data_get($row, 'location_name'),
            'datetime' => data_get($row, 'datetime'),
            'class_code' => data_get($row, 'class', 'AMB'),
            'status' => data_get($row, 'status', 'arrived'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('encounter', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
