<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class MedicationBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'medication_id', data_get($row, 'id_medication')),
            'code' => data_get($row, 'code', data_get($row, 'kfa_code')),
            'display' => data_get($row, 'display', data_get($row, 'medication_name')),
            'system' => data_get($row, 'system', 'http://sys-ids.kemkes.go.id/kfa'),
            'status' => data_get($row, 'status', 'active'),
            'form_code' => data_get($row, 'form_code'),
            'form_display' => data_get($row, 'form_display'),
        ];

        if (!$data['code']) {
            return null;
        }

        return Satusehat::send('medication', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
