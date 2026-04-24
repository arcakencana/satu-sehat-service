<?php

namespace App\Services\SatuSehat;

use Illuminate\Support\Facades\DB;

class PatientIHSService
{
    public function get(?string $noRkmMedis): ?string
    {
        if (!$noRkmMedis) {
            return null;
        }

        $cached = DB::table('satu_sehat_patient')
            ->where('no_rkm_medis', $noRkmMedis)
            ->value('ihs_number');

        if ($cached) {
            return $cached;
        }

        $nik = DB::table('pasien')
            ->where('no_rkm_medis', $noRkmMedis)
            ->value('no_ktp');

        if (!$nik) {
            return null;
        }

        $json = app(FhirClient::class)->request(
            'get',
            '/Patient',
            [],
            [
                'identifier' => 'https://fhir.kemkes.go.id/id/nik|'.trim($nik),
            ]
        );

        $ihs = data_get($json, 'entry.0.resource.id');

        if (!$ihs) {
            return null;
        }

        DB::table('satu_sehat_patient')->updateOrInsert(
            ['no_rkm_medis' => $noRkmMedis],
            [
                'ihs_number' => $ihs,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return $ihs;
    }
}
