<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class MedicationDispenseBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'medication' => data_get($row, 'medication_id', data_get($row, 'id_medication')),
            'medication_display' => data_get($row, 'medication_name'),
            'request' => data_get($row, 'medication_request_id'),
            'datetime' => data_get($row, 'datetime'),
            'dosage_instruction' => data_get($row, 'dosage_instruction'),
        ];

        if (!$data['patient'] || !$data['medication']) {
            return null;
        }

        return Satusehat::send('medicationdispense', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
