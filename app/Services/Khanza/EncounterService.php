<?php

namespace App\Services\Khanza;

use Illuminate\Support\Facades\DB;

class EncounterService
{
    public function get(?string $date = null, ?int $limit = null)
    {
        $date ??= now()->toDateString();

        $query = DB::table('reg_periksa as rp')
            ->select(
                'rp.no_rawat',
                'rp.no_rkm_medis',
                'rp.kd_dokter',
                'rp.tgl_registrasi',
                'rp.jam_reg',
                'rp.status_lanjut'
            )
            ->whereDate('rp.tgl_registrasi', $date)
            ->orderBy('rp.tgl_registrasi')
            ->orderBy('rp.jam_reg');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
