<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class EpisodeOfCareBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'episode_of_care_id', data_get($row, 'no_rawat')),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'doctor_display' => data_get($row, 'doctor_name'),
            'datetime' => data_get($row, 'datetime'),
            'end_datetime' => data_get($row, 'end_datetime'),
            'status' => data_get($row, 'status', 'active'),
            'type' => data_get($row, 'type'),
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('episodeofcare', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
