<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class CarePlanBridge
{
    public function send($row)
    {
        $data = [
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'title' => data_get($row, 'title', 'Care Plan'),
            'description' => data_get($row, 'rtl'),
            'datetime' => data_get($row, 'datetime'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('careplan', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
