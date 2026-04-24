<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class LabDiagnosticReportBridge
{
    public function send($row, $observations = [])
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'code', 'LAB'),
            'display' => data_get($row, 'display', 'Laboratory Report'),
            'system' => data_get($row, 'system', 'http://loinc.org'),
            'datetime' => data_get($row, 'datetime'),
            'result' => $observations,
        ];

        if (!$data['patient'] || !$data['encounter']) {
            return null;
        }

        return Satusehat::send('diagnosticreport', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
