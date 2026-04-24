<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class LabObservationBridge
{
    public function send($row)
    {
        $value = data_get($row, 'nilai');
        $value = is_string($value) ? str_replace(',', '.', $value) : $value;
        $value = is_numeric($value) ? (float) $value : null;

        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'code'),
            'display' => data_get($row, 'display'),
            'system' => data_get($row, 'system'),
            'value' => $value,
            'unit' => data_get($row, 'satuan'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient'] || !$data['encounter'] || !$data['code'] || $data['value'] === null) {
            return null;
        }

        return Satusehat::send('observation', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
