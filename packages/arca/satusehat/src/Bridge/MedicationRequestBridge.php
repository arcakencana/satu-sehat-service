<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class MedicationRequestBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'resep_id', data_get($row, 'no_resep')),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'medication' => data_get($row, 'medication_id', data_get($row, 'id_medication')),
            'medication_display' => data_get($row, 'medication_name'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'doctor_display' => data_get($row, 'doctor_name'),
            'datetime' => data_get($row, 'datetime'),
            'dosage_instruction' => data_get($row, 'dosage_instruction'),
            'note' => data_get($row, 'aturan_pakai'),
        ];

        if (!$data['patient'] || !$data['medication']) {
            return null;
        }

        return Satusehat::send('medicationrequest', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
