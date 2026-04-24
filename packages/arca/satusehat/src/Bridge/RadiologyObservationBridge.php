<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class RadiologyObservationBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'code', '18748-4'),
            'display' => data_get($row, 'display', 'Diagnostic imaging study'),
            'system' => data_get($row, 'system', 'http://loinc.org'),
            'value_string' => data_get($row, 'hasil', 'Radiology observation'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient'] || !$data['encounter']) {
            return null;
        }

        return Satusehat::send('observation', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
