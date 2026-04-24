<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class ConditionBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'kd_penyakit'),
            'display' => data_get($row, 'nm_penyakit'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient'] || !$data['code']) {
            return null;
        }

        return Satusehat::send('condition', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
