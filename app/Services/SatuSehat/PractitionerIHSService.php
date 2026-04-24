<?php

namespace App\Services\SatuSehat;

use Illuminate\Support\Facades\DB;

class PractitionerIHSService
{
    public function get(?string $kdDokter): ?string
    {
        if (!$kdDokter) {
            return null;
        }

        $cached = DB::table('satu_sehat_practitioner')
            ->where('nik', $kdDokter)
            ->value('ihs_number');

        if ($cached) {
            return $cached;
        }

        $nik = DB::table('pegawai')
            ->where('nik', $kdDokter)
            ->value('no_ktp');

        if (!$nik) {
            return null;
        }

        $json = app(FhirClient::class)->request(
            'get',
            '/Practitioner',
            [],
            [
                'identifier' => 'https://fhir.kemkes.go.id/id/nik|'.trim($nik),
            ]
        );

        $ihs = data_get($json, 'entry.0.resource.id');

        if (!$ihs) {
            return null;
        }

        DB::table('satu_sehat_practitioner')->updateOrInsert(
            ['kd_dokter' => $kdDokter],
            [
                'ihs_number' => $ihs,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return $ihs;
    }
}
