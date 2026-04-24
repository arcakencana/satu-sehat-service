<?php

namespace Arca\Satusehat\Bridge;

use Arca\Satusehat\Facades\Satusehat;

class CompositionBridge
{
    public function send($row)
    {
        $section = data_get($row, 'section');

        if (!$section && data_get($row, 'description')) {
            $section = [[
                'title' => data_get($row, 'section_title', 'Ringkasan Klinis'),
                'text' => [
                    'status' => 'generated',
                    'div' => '<div xmlns="http://www.w3.org/1999/xhtml">'.e(data_get($row, 'description')).'</div>',
                ],
            ]];
        }

        $data = [
            'identifier' => data_get($row, 'composition_id', data_get($row, 'no_rawat')),
            'patient' => data_get($row, 'patient_ihs'),
            'patient_display' => data_get($row, 'patient_name'),
            'encounter' => data_get($row, 'encounter_id'),
            'doctor' => data_get($row, 'doctor_ihs'),
            'doctor_display' => data_get($row, 'doctor_name'),
            'datetime' => data_get($row, 'datetime'),
            'title' => data_get($row, 'title', 'Resume Medis'),
            'code' => data_get($row, 'code', '18842-5'),
            'display' => data_get($row, 'display', 'Discharge summary'),
            'system' => data_get($row, 'system', 'http://loinc.org'),
            'section' => $section,
        ];

        if (!$data['patient']) {
            return null;
        }

        return Satusehat::send('composition', array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
