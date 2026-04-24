<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class RadiologyImagingStudyBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'noorder'),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'datetime' => data_get($row, 'datetime'),
            'description' => data_get($row, 'pemeriksaan', 'Radiology Study'),
            'service_request' => data_get($row, 'service_request_id'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('imagingstudy', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
