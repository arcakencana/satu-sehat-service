<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class ClinicalImpressionBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'description' => data_get($row, 'penilaian'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('clinicalimpression', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
