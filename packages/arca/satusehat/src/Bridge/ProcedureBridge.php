<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class ProcedureBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'kode_prosedur'),
            'display' => data_get($row, 'nama_prosedur'),
            'system' => data_get($row, 'system', 'http://hl7.org/fhir/sid/icd-9-cm'),
            'datetime' => data_get($row, 'datetime'),
            'doctor' => data_get($row, 'doctor_ihs'),
        ];

        if (!$data['patient'] || !$data['code']) {
            return null;
        }

        return Satusehat::send('procedure', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
