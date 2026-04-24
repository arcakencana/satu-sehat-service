<?php

namespace App\Services\SatuSehat;

use Illuminate\Support\Facades\DB;

class EncounterSendService
{

    public function send($row)
    {

        $patient_ihs = app(PatientIHSService::class)->get($row->no_rkm_medis);
        $practitioner_ihs  = app(PractitionerIHSService::class)->get($row->kd_dokter);

        if(!$patient_ihs || !$practitioner_ihs){
            return;
        }

        $datetime = date('c',strtotime(
            $row->tgl_registrasi.' '.$row->jam_reg
        ));

        $payload = [

            "resourceType" => "Encounter",

            "status" => "arrived",

            "class" => [
                "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
                "code" => "AMB",
                "display" => "ambulatory"
            ],

            "subject" => [
                "reference" => "Patient/".$data->patient_ihs,
                "display"   => $data->patient_name
            ],

            "participant" => [
                [
                    "type" => [
                        [
                            "coding" => [
                                [
                                    "system" => "http://terminology.hl7.org/CodeSystem/v3-ParticipationType",
                                    "code" => "ATND",
                                    "display" => "attender"
                                ]
                            ]
                        ]
                    ],
                    "individual" => [
                        "reference" => "Practitioner/".$data->doctor_ihs,
                        "display"   => $data->doctor_name
                    ]
                ]
            ],

            "period" => [
                "start" => $data->datetime
            ],

            "location" => [
                [
                    "location" => [
                        "reference" => "Location/".$data->location_id,
                        "display"   => $data->location_name
                    ]
                ]
            ],

            "statusHistory" => [
                [
                    "status" => "arrived",
                    "period" => [
                        "start" => $data->datetime,
                        "end"   => now()->toIso8601String()
                    ]
                ]
            ],

            "serviceProvider" => [
                "reference" => "Organization/".config('satusehat.organization_id')
            ],

            "identifier" => [
                [
                    "system" => "http://sys-ids.kemkes.go.id/encounter/".config('satusehat.organization_id'),
                    "value"  => $data->no_rawat
                ]
            ]

        ];

        $response = app(FhirClient::class)
        ->request('post','/Encounter',$payload);

        DB::table('satu_sehat_encounter')->insert([
            'no_rawat'=>$row->no_rawat,
            'encounter_id'=>$response['id']
        ]);

    }

}