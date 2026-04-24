<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class LabSpecimenBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'code' => data_get($row, 'specimen_code'),
            'display' => data_get($row, 'specimen_display'),
            'system' => data_get($row, 'specimen_system', 'http://snomed.info/sct'),
            'type' => data_get($row, 'type', 'Blood specimen'),
            'datetime' => data_get($row, 'datetime'),
            'service_request_id' => data_get($row, 'service_request_id'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('specimen', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
