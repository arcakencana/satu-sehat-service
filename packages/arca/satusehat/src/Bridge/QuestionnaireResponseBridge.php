<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class QuestionnaireResponseBridge
{
    public function send($row)
    {
        $data = [
            'identifier' => data_get($row, 'questionnaire_response_id', data_get($row, 'no_rawat')),
            'questionnaire' => data_get($row, 'questionnaire'),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'doctor_display' => data_get($row, 'doctor_name'),
            'datetime' => data_get($row, 'datetime'),
            'item' => data_get($row, 'item', []),
            'status' => data_get($row, 'status', 'completed'),
        ];

        if (!$data['questionnaire']) {
            return null;
        }

        return Satusehat::send('questionnaireresponse', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
