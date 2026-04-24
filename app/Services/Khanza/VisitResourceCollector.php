<?php

namespace App\Services\Khanza;

use App\Services\SatuSehat\PatientIHSService;
use App\Services\SatuSehat\PractitionerIHSService;
use Illuminate\Support\Facades\DB;

class VisitResourceCollector
{
    public function collect(string $noRawat): array
    {
        $encounter = $this->encounter($noRawat);

        if (!$encounter) {
            return [];
        }

        return [
            'encounter' => [$encounter],
            'condition' => $this->conditions($encounter),
            'observation' => $this->observations($encounter),
            'procedure' => $this->procedures($encounter),
            'clinical_impression' => $this->clinicalImpressions($encounter),
            'care_plan' => $this->carePlans($encounter),
            'medication' => $this->medications($encounter),
            'medication_request' => $this->medicationRequests($encounter),
            'medication_dispense' => $this->medicationDispenses($encounter),
            'medication_statement' => $this->medicationStatements($encounter),
            'lab_service_request' => $this->labServiceRequests($encounter),
            'specimen' => $this->labSpecimens($encounter),
            'lab_observation' => $this->labObservations($encounter),
            'diagnostic_report' => $this->labDiagnosticReports($encounter),
            'radiology_service_request' => $this->radiologyServiceRequests($encounter),
            'imaging_study' => $this->radiologyImagingStudies($encounter),
            'radiology_observation' => $this->radiologyObservations($encounter),
            'radiology_diagnostic_report' => $this->radiologyDiagnosticReports($encounter),
            'composition' => $this->compositions($encounter),
            'questionnaire_response' => [],
        ];
    }

    protected function encounter(string $noRawat): ?array
    {
        $row = DB::table('reg_periksa as rp')
            ->join('pasien as p', 'rp.no_rkm_medis', '=', 'p.no_rkm_medis')
            ->leftJoin('dokter as d', 'rp.kd_dokter', '=', 'd.kd_dokter')
            ->leftJoin('poliklinik as pl', 'rp.kd_poli', '=', 'pl.kd_poli')
            ->leftJoin('satu_sehat_mapping_lokasi_ralan as mlr', 'rp.kd_poli', '=', 'mlr.kd_poli')
            ->leftJoin('satu_sehat_encounter as se', 'rp.no_rawat', '=', 'se.no_rawat')
            ->select(
                'rp.no_rawat',
                'rp.no_rkm_medis',
                'rp.kd_dokter',
                'rp.kd_poli',
                'rp.tgl_registrasi',
                'rp.jam_reg',
                'rp.status_lanjut',
                'p.nm_pasien',
                'd.nm_dokter',
                'pl.nm_poli',
                'mlr.id_lokasi_satusehat',
                'se.id_encounter'
            )
            ->where('rp.no_rawat', $noRawat)
            ->first();

        if (!$row) {
            return null;
        }

        return [
            'no_rawat' => $row->no_rawat,
            'no_rkm_medis' => $row->no_rkm_medis,
            'kd_dokter' => $row->kd_dokter,
            'patient_name' => $row->nm_pasien,
            'doctor_name' => $row->nm_dokter,
            'location_id' => $row->id_lokasi_satusehat,
            'location_name' => $row->nm_poli,
            'datetime' => $this->isoDateTime($row->tgl_registrasi, $row->jam_reg),
            'class' => $row->status_lanjut === 'Ranap' ? 'IMP' : 'AMB',
            'status' => 'arrived',
            'patient_ihs' => $this->patientIhs($row->no_rkm_medis),
            'doctor_ihs' => $this->practitionerIhs($row->kd_dokter),
            'encounter_id' => $row->id_encounter,
        ];
    }

    protected function conditions(array $encounter): array
    {
        return DB::table('diagnosa_pasien as dp')
            ->join('penyakit as py', 'dp.kd_penyakit', '=', 'py.kd_penyakit')
            ->leftJoin('satu_sehat_condition as sc', function ($join) {
                $join->on('dp.no_rawat', '=', 'sc.no_rawat')
                    ->on('dp.kd_penyakit', '=', 'sc.kd_penyakit')
                    ->on('dp.status', '=', 'sc.status');
            })
            ->select(
                'dp.no_rawat',
                'dp.kd_penyakit',
                'dp.status',
                'dp.prioritas',
                'py.nm_penyakit',
                'sc.id_condition'
            )
            ->where('dp.no_rawat', $encounter['no_rawat'])
            ->where('dp.status', 'Ralan')
            ->orderBy('dp.prioritas')
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_rawat' => $row->no_rawat,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'doctor_ihs' => $encounter['doctor_ihs'],
                'kd_penyakit' => $row->kd_penyakit,
                'nm_penyakit' => $row->nm_penyakit,
                'datetime' => $encounter['datetime'],
                'condition_id' => $row->id_condition,
            ]))
            ->all();
    }

    protected function observations(array $encounter): array
    {
        $rows = DB::table('pemeriksaan_ralan')
            ->where('no_rawat', $encounter['no_rawat'])
            ->orderBy('tgl_perawatan')
            ->orderBy('jam_rawat')
            ->get();

        $observations = [];

        foreach ($rows as $row) {
            $base = [
                'no_rawat' => $row->no_rawat,
                'tgl_perawatan' => $row->tgl_perawatan,
                'jam_rawat' => $row->jam_rawat,
                'status' => 'Ralan',
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'doctor_ihs' => $encounter['doctor_ihs'],
                'datetime' => $this->isoDateTime($row->tgl_perawatan, $row->jam_rawat),
            ];

            if ($this->filled($row->suhu_tubuh)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvsuhu',
                    'code' => '8310-5',
                    'display' => 'Body temperature',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->suhu_tubuh),
                    'unit' => 'Cel',
                ]);
            }

            if ($this->filled($row->nadi)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvnadi',
                    'code' => '8867-4',
                    'display' => 'Heart rate',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->nadi),
                    'unit' => '/min',
                ]);
            }

            if ($this->filled($row->respirasi)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvrespirasi',
                    'code' => '9279-1',
                    'display' => 'Respiratory rate',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->respirasi),
                    'unit' => '/min',
                ]);
            }

            if ($this->filled($row->tinggi)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvtb',
                    'code' => '8302-2',
                    'display' => 'Body height',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->tinggi),
                    'unit' => 'cm',
                ]);
            }

            if ($this->filled($row->berat)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvbb',
                    'code' => '29463-7',
                    'display' => 'Body weight',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->berat),
                    'unit' => 'kg',
                ]);
            }

            if ($this->filled($row->spo2)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvspo2',
                    'code' => '59408-5',
                    'display' => 'Oxygen saturation in Arterial blood by Pulse oximetry',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->spo2),
                    'unit' => '%',
                ]);
            }

            if ($this->filled($row->gcs)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvgcs',
                    'code' => '9269-2',
                    'display' => 'Glasgow coma score total',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->gcs),
                    'unit' => '{score}',
                ]);
            }

            if ($this->filled($row->kesadaran)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvkesadaran',
                    'code' => '67775-7',
                    'display' => 'Level of consciousness',
                    'system' => 'http://loinc.org',
                    'value_string' => $row->kesadaran,
                ]);
            }

            if ($this->filled($row->lingkar_perut)) {
                $observations[] = $this->clean($base + [
                    'tracking_table' => 'satu_sehat_observationttvlp',
                    'code' => '8280-0',
                    'display' => 'Waist Circumference at umbilicus by Tape measure',
                    'system' => 'http://loinc.org',
                    'value' => $this->numeric($row->lingkar_perut),
                    'unit' => 'cm',
                ]);
            }

            if ($this->filled($row->tensi)) {
                [$systolic, $diastolic] = $this->bloodPressureComponents($row->tensi);

                if ($systolic || $diastolic) {
                    $observations[] = $this->clean($base + [
                        'tracking_table' => 'satu_sehat_observationttvtensi',
                        'code' => '85354-9',
                        'display' => 'Blood pressure panel with all children optional',
                        'system' => 'http://loinc.org',
                        'component' => array_values(array_filter([
                            $systolic ? [
                                'code' => [
                                    'coding' => [[
                                        'system' => 'http://loinc.org',
                                        'code' => '8480-6',
                                        'display' => 'Systolic blood pressure',
                                    ]],
                                ],
                                'valueQuantity' => [
                                    'value' => $systolic,
                                    'unit' => 'mm[Hg]',
                                    'system' => 'http://unitsofmeasure.org',
                                    'code' => 'mm[Hg]',
                                ],
                            ] : null,
                            $diastolic ? [
                                'code' => [
                                    'coding' => [[
                                        'system' => 'http://loinc.org',
                                        'code' => '8462-4',
                                        'display' => 'Diastolic blood pressure',
                                    ]],
                                ],
                                'valueQuantity' => [
                                    'value' => $diastolic,
                                    'unit' => 'mm[Hg]',
                                    'system' => 'http://unitsofmeasure.org',
                                    'code' => 'mm[Hg]',
                                ],
                            ] : null,
                        ])),
                    ]);
                }
            }
        }

        return $observations;
    }

    protected function procedures(array $encounter): array
    {
        return DB::table('prosedur_pasien as pp')
            ->join('icd9 as icd9', 'pp.kode', '=', 'icd9.kode')
            ->leftJoin('satu_sehat_procedure as sp', function ($join) {
                $join->on('pp.no_rawat', '=', 'sp.no_rawat')
                    ->on('pp.kode', '=', 'sp.kode')
                    ->on('pp.status', '=', 'sp.status');
            })
            ->select(
                'pp.no_rawat',
                'pp.kode',
                'pp.status',
                'icd9.deskripsi_panjang',
                'sp.id_procedure'
            )
            ->where('pp.no_rawat', $encounter['no_rawat'])
            ->where('pp.status', 'Ralan')
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_rawat' => $row->no_rawat,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'doctor_ihs' => $encounter['doctor_ihs'],
                'kode_prosedur' => $row->kode,
                'nama_prosedur' => $row->deskripsi_panjang,
                'datetime' => $encounter['datetime'],
                'procedure_id' => $row->id_procedure,
            ]))
            ->all();
    }

    protected function clinicalImpressions(array $encounter): array
    {
        return DB::table('pemeriksaan_ralan as pr')
            ->leftJoin('satu_sehat_clinicalimpression as sci', function ($join) {
                $join->on('pr.no_rawat', '=', 'sci.no_rawat')
                    ->on('pr.tgl_perawatan', '=', 'sci.tgl_perawatan')
                    ->on('pr.jam_rawat', '=', 'sci.jam_rawat')
                    ->where('sci.status', '=', 'Ralan');
            })
            ->select('pr.no_rawat', 'pr.tgl_perawatan', 'pr.jam_rawat', 'pr.penilaian', 'sci.id_clinicalimpression')
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->whereNotNull('pr.penilaian')
            ->where('pr.penilaian', '!=', '')
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_rawat' => $row->no_rawat,
                'tgl_perawatan' => $row->tgl_perawatan,
                'jam_rawat' => $row->jam_rawat,
                'status' => 'Ralan',
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'doctor_ihs' => $encounter['doctor_ihs'],
                'datetime' => $this->isoDateTime($row->tgl_perawatan, $row->jam_rawat),
                'penilaian' => $row->penilaian,
                'clinicalimpression_id' => $row->id_clinicalimpression,
            ]))
            ->all();
    }

    protected function carePlans(array $encounter): array
    {
        return DB::table('pemeriksaan_ralan as pr')
            ->leftJoin('satu_sehat_careplan as scp', function ($join) {
                $join->on('pr.no_rawat', '=', 'scp.no_rawat')
                    ->on('pr.tgl_perawatan', '=', 'scp.tgl_perawatan')
                    ->on('pr.jam_rawat', '=', 'scp.jam_rawat')
                    ->where('scp.status', '=', 'Ralan');
            })
            ->select('pr.no_rawat', 'pr.tgl_perawatan', 'pr.jam_rawat', 'pr.rtl', 'scp.id_careplan')
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->whereNotNull('pr.rtl')
            ->where('pr.rtl', '!=', '')
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_rawat' => $row->no_rawat,
                'tgl_perawatan' => $row->tgl_perawatan,
                'jam_rawat' => $row->jam_rawat,
                'status' => 'Ralan',
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'datetime' => $this->isoDateTime($row->tgl_perawatan, $row->jam_rawat),
                'rtl' => $row->rtl,
                'careplan_id' => $row->id_careplan,
            ]))
            ->all();
    }

    protected function medications(array $encounter): array
    {
        return DB::table('resep_obat as ro')
            ->join('resep_dokter as rd', 'ro.no_resep', '=', 'rd.no_resep')
            ->join('databarang as db', 'rd.kode_brng', '=', 'db.kode_brng')
            ->join('satu_sehat_mapping_obat as smo', 'db.kode_brng', '=', 'smo.kode_brng')
            ->leftJoin('satu_sehat_medication as sm', 'db.kode_brng', '=', 'sm.kode_brng')
            ->select(
                'db.kode_brng',
                'db.nama_brng',
                'smo.obat_code',
                'smo.obat_system',
                'smo.obat_display',
                'smo.form_code',
                'smo.form_system',
                'smo.form_display',
                'sm.id_medication'
            )
            ->where('ro.no_rawat', $encounter['no_rawat'])
            ->distinct()
            ->get()
            ->map(fn ($row) => $this->clean([
                'kode_brng' => $row->kode_brng,
                'medication_id' => $row->id_medication,
                'code' => $row->obat_code,
                'display' => $row->obat_display ?: $row->nama_brng,
                'system' => $row->obat_system,
                'form_code' => $row->form_code,
                'form_system' => $row->form_system,
                'form_display' => $row->form_display,
            ]))
            ->all();
    }

    protected function medicationRequests(array $encounter): array
    {
        return DB::table('resep_obat as ro')
            ->join('resep_dokter as rd', 'ro.no_resep', '=', 'rd.no_resep')
            ->join('databarang as db', 'rd.kode_brng', '=', 'db.kode_brng')
            ->leftJoin('satu_sehat_medication as sm', 'db.kode_brng', '=', 'sm.kode_brng')
            ->leftJoin('satu_sehat_medicationrequest as smr', function ($join) {
                $join->on('ro.no_resep', '=', 'smr.no_resep')
                    ->on('rd.kode_brng', '=', 'smr.kode_brng');
            })
            ->select(
                'ro.no_resep',
                'ro.kd_dokter',
                'ro.tgl_peresepan',
                'ro.jam_peresepan',
                'rd.kode_brng',
                'rd.aturan_pakai',
                'db.nama_brng',
                'sm.id_medication',
                'smr.id_medicationrequest'
            )
            ->where('ro.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(function ($row) use ($encounter) {
                return $this->clean([
                    'no_resep' => $row->no_resep,
                    'kode_brng' => $row->kode_brng,
                    'patient_ihs' => $encounter['patient_ihs'],
                    'patient_name' => $encounter['patient_name'],
                    'encounter_id' => $encounter['encounter_id'],
                    'doctor_ihs' => $this->practitionerIhs($row->kd_dokter) ?: $encounter['doctor_ihs'],
                    'doctor_name' => $encounter['doctor_name'],
                    'medication_id' => $row->id_medication,
                    'medication_name' => $row->nama_brng,
                    'datetime' => $this->isoDateTime($row->tgl_peresepan, $row->jam_peresepan),
                    'aturan_pakai' => $row->aturan_pakai,
                    'medicationrequest_id' => $row->id_medicationrequest,
                ]);
            })
            ->all();
    }

    protected function medicationDispenses(array $encounter): array
    {
        return DB::table('detail_pemberian_obat as dpo')
            ->join('databarang as db', 'dpo.kode_brng', '=', 'db.kode_brng')
            ->leftJoin('satu_sehat_medication as sm', 'dpo.kode_brng', '=', 'sm.kode_brng')
            ->leftJoin('satu_sehat_medicationdispense as smd', function ($join) {
                $join->on('dpo.no_rawat', '=', 'smd.no_rawat')
                    ->on('dpo.tgl_perawatan', '=', 'smd.tgl_perawatan')
                    ->on('dpo.jam', '=', 'smd.jam')
                    ->on('dpo.kode_brng', '=', 'smd.kode_brng')
                    ->on('dpo.no_batch', '=', 'smd.no_batch')
                    ->on('dpo.no_faktur', '=', 'smd.no_faktur');
            })
            ->select(
                'dpo.no_rawat',
                'dpo.tgl_perawatan',
                'dpo.jam',
                'dpo.kode_brng',
                'dpo.no_batch',
                'dpo.no_faktur',
                'db.nama_brng',
                'sm.id_medication',
                'smd.id_medicationdispanse'
            )
            ->where('dpo.no_rawat', $encounter['no_rawat'])
            ->where('dpo.status', 'Ralan')
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_rawat' => $row->no_rawat,
                'tgl_perawatan' => $row->tgl_perawatan,
                'jam' => $row->jam,
                'kode_brng' => $row->kode_brng,
                'no_batch' => $row->no_batch,
                'no_faktur' => $row->no_faktur,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'medication_id' => $row->id_medication,
                'medication_name' => $row->nama_brng,
                'datetime' => $this->isoDateTime($row->tgl_perawatan, $row->jam),
                'medicationdispense_id' => $row->id_medicationdispanse,
            ]))
            ->all();
    }

    protected function medicationStatements(array $encounter): array
    {
        return DB::table('resep_obat as ro')
            ->join('resep_dokter as rd', 'ro.no_resep', '=', 'rd.no_resep')
            ->join('databarang as db', 'rd.kode_brng', '=', 'db.kode_brng')
            ->leftJoin('satu_sehat_medication as sm', 'rd.kode_brng', '=', 'sm.kode_brng')
            ->leftJoin('satu_sehat_medicationstatement as sms', function ($join) {
                $join->on('ro.no_resep', '=', 'sms.no_resep')
                    ->on('rd.kode_brng', '=', 'sms.kode_brng');
            })
            ->select(
                'ro.no_resep',
                'ro.tgl_peresepan',
                'ro.jam_peresepan',
                'rd.kode_brng',
                'db.nama_brng',
                'sm.id_medication',
                'sms.id_medicationstatement'
            )
            ->where('ro.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'no_resep' => $row->no_resep,
                'kode_brng' => $row->kode_brng,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'medication_id' => $row->id_medication,
                'medication_name' => $row->nama_brng,
                'datetime' => $this->isoDateTime($row->tgl_peresepan, $row->jam_peresepan),
                'medicationstatement_id' => $row->id_medicationstatement,
            ]))
            ->all();
    }

    protected function labServiceRequests(array $encounter): array
    {
        return DB::table('permintaan_lab as pl')
            ->join('permintaan_detail_permintaan_lab as pdl', 'pl.noorder', '=', 'pdl.noorder')
            ->join('jns_perawatan_lab as jpl', 'pdl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->join('template_laboratorium as tl', 'pdl.id_template', '=', 'tl.id_template')
            ->join('satu_sehat_mapping_lab as sml', 'tl.id_template', '=', 'sml.id_template')
            ->leftJoin('satu_sehat_servicerequest_lab as ssl', function ($join) {
                $join->on('pdl.noorder', '=', 'ssl.noorder')
                    ->on('pdl.kd_jenis_prw', '=', 'ssl.kd_jenis_prw')
                    ->on('pdl.id_template', '=', 'ssl.id_template');
            })
            ->select(
                'pl.noorder',
                'pl.tgl_permintaan',
                'pl.jam_permintaan',
                'pl.dokter_perujuk',
                'pdl.kd_jenis_prw',
                'pdl.id_template',
                'jpl.nm_perawatan',
                'sml.code',
                'sml.system',
                'sml.display',
                'ssl.id_servicerequest'
            )
            ->where('pl.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(function ($row) use ($encounter) {
                return $this->clean([
                    'noorder' => $row->noorder,
                    'kd_jenis_prw' => $row->kd_jenis_prw,
                    'id_template' => $row->id_template,
                    'patient_ihs' => $encounter['patient_ihs'],
                    'patient_name' => $encounter['patient_name'],
                    'encounter_id' => $encounter['encounter_id'],
                    'doctor_ihs' => $this->practitionerIhs($row->dokter_perujuk) ?: $encounter['doctor_ihs'],
                    'code' => $row->code,
                    'display' => $row->display ?: $row->nm_perawatan,
                    'system' => $row->system,
                    'datetime' => $this->isoDateTime($row->tgl_permintaan, $row->jam_permintaan),
                    'servicerequest_id' => $row->id_servicerequest,
                ]);
            })
            ->all();
    }

    protected function labSpecimens(array $encounter): array
    {
        return DB::table('permintaan_lab as pl')
            ->join('permintaan_detail_permintaan_lab as pdl', 'pl.noorder', '=', 'pdl.noorder')
            ->join('template_laboratorium as tl', 'pdl.id_template', '=', 'tl.id_template')
            ->join('satu_sehat_mapping_lab as sml', 'tl.id_template', '=', 'sml.id_template')
            ->leftJoin('satu_sehat_specimen_lab as ssl', function ($join) {
                $join->on('pdl.noorder', '=', 'ssl.noorder')
                    ->on('pdl.kd_jenis_prw', '=', 'ssl.kd_jenis_prw')
                    ->on('pdl.id_template', '=', 'ssl.id_template');
            })
            ->select(
                'pl.noorder',
                'pl.tgl_sampel',
                'pl.jam_sampel',
                'pdl.kd_jenis_prw',
                'pdl.id_template',
                'sml.sampel_code',
                'sml.sampel_system',
                'sml.sampel_display',
                'ssl.id_specimen'
            )
            ->where('pl.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'id_template' => $row->id_template,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'specimen_code' => $row->sampel_code,
                'specimen_system' => $row->sampel_system,
                'specimen_display' => $row->sampel_display,
                'datetime' => $this->isoDateTime($row->tgl_sampel, $row->jam_sampel),
                'service_request_id' => null,
                'specimen_id' => $row->id_specimen,
            ]))
            ->all();
    }

    protected function labObservations(array $encounter): array
    {
        return DB::table('permintaan_lab as pl')
            ->join('detail_periksa_lab as dpl', 'pl.no_rawat', '=', 'dpl.no_rawat')
            ->join('template_laboratorium as tl', 'dpl.id_template', '=', 'tl.id_template')
            ->join('satu_sehat_mapping_lab as sml', 'tl.id_template', '=', 'sml.id_template')
            ->leftJoin('satu_sehat_observation_lab as sol', function ($join) {
                $join->on('pl.noorder', '=', 'sol.noorder')
                    ->on('dpl.kd_jenis_prw', '=', 'sol.kd_jenis_prw')
                    ->on('dpl.id_template', '=', 'sol.id_template');
            })
            ->select(
                'pl.noorder',
                'dpl.kd_jenis_prw',
                'dpl.id_template',
                'dpl.tgl_periksa',
                'dpl.jam',
                'dpl.nilai',
                'tl.satuan',
                'tl.Pemeriksaan',
                'sml.code',
                'sml.system',
                'sml.display',
                'sol.id_observation'
            )
            ->where('pl.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'id_template' => $row->id_template,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'code' => $row->code,
                'display' => $row->display ?: $row->Pemeriksaan,
                'system' => $row->system,
                'value' => $this->numeric($row->nilai),
                'value_string' => $this->numeric($row->nilai) === null ? $row->nilai : null,
                'unit' => $row->satuan,
                'datetime' => $this->isoDateTime($row->tgl_periksa, $row->jam),
                'observation_id' => $row->id_observation,
            ]))
            ->all();
    }

    protected function labDiagnosticReports(array $encounter): array
    {
        return DB::table('permintaan_lab as pl')
            ->join('permintaan_detail_permintaan_lab as pdl', 'pl.noorder', '=', 'pdl.noorder')
            ->join('jns_perawatan_lab as jpl', 'pdl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->join('template_laboratorium as tl', 'pdl.id_template', '=', 'tl.id_template')
            ->leftJoin('satu_sehat_diagnosticreport_lab as sdl', function ($join) {
                $join->on('pdl.noorder', '=', 'sdl.noorder')
                    ->on('pdl.kd_jenis_prw', '=', 'sdl.kd_jenis_prw')
                    ->on('pdl.id_template', '=', 'sdl.id_template');
            })
            ->select(
                'pl.noorder',
                'pdl.kd_jenis_prw',
                'pdl.id_template',
                'pl.tgl_hasil',
                'pl.jam_hasil',
                'jpl.nm_perawatan',
                'tl.Pemeriksaan',
                'sdl.id_diagnosticreport'
            )
            ->where('pl.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'id_template' => $row->id_template,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'code' => 'LAB',
                'display' => $row->nm_perawatan ?: $row->Pemeriksaan,
                'system' => 'http://loinc.org',
                'datetime' => $this->isoDateTime($row->tgl_hasil, $row->jam_hasil),
                'diagnosticreport_id' => $row->id_diagnosticreport,
            ]))
            ->all();
    }

    protected function radiologyServiceRequests(array $encounter): array
    {
        return DB::table('permintaan_radiologi as pr')
            ->join('permintaan_pemeriksaan_radiologi as ppr', 'pr.noorder', '=', 'ppr.noorder')
            ->join('jns_perawatan_radiologi as jpr', 'ppr.kd_jenis_prw', '=', 'jpr.kd_jenis_prw')
            ->join('satu_sehat_mapping_radiologi as smr', 'jpr.kd_jenis_prw', '=', 'smr.kd_jenis_prw')
            ->leftJoin('satu_sehat_servicerequest_radiologi as ssr', function ($join) {
                $join->on('ppr.noorder', '=', 'ssr.noorder')
                    ->on('ppr.kd_jenis_prw', '=', 'ssr.kd_jenis_prw');
            })
            ->select(
                'pr.noorder',
                'pr.tgl_permintaan',
                'pr.jam_permintaan',
                'pr.dokter_perujuk',
                'ppr.kd_jenis_prw',
                'jpr.nm_perawatan',
                'smr.code',
                'smr.system',
                'smr.display',
                'ssr.id_servicerequest'
            )
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(function ($row) use ($encounter) {
                return $this->clean([
                    'noorder' => $row->noorder,
                    'kd_jenis_prw' => $row->kd_jenis_prw,
                    'patient_ihs' => $encounter['patient_ihs'],
                    'patient_name' => $encounter['patient_name'],
                    'encounter_id' => $encounter['encounter_id'],
                    'doctor_ihs' => $this->practitionerIhs($row->dokter_perujuk) ?: $encounter['doctor_ihs'],
                    'code' => $row->code,
                    'display' => $row->display ?: $row->nm_perawatan,
                    'system' => $row->system,
                    'datetime' => $this->isoDateTime($row->tgl_permintaan, $row->jam_permintaan),
                    'servicerequest_id' => $row->id_servicerequest,
                ]);
            })
            ->all();
    }

    protected function radiologyImagingStudies(array $encounter): array
    {
        return DB::table('permintaan_radiologi as pr')
            ->join('permintaan_pemeriksaan_radiologi as ppr', 'pr.noorder', '=', 'ppr.noorder')
            ->join('jns_perawatan_radiologi as jpr', 'ppr.kd_jenis_prw', '=', 'jpr.kd_jenis_prw')
            ->select(
                'pr.noorder',
                'pr.tgl_hasil',
                'pr.jam_hasil',
                'ppr.kd_jenis_prw',
                'jpr.nm_perawatan'
            )
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'identifier' => $row->noorder.'-'.$row->kd_jenis_prw,
                'datetime' => $this->isoDateTime($row->tgl_hasil, $row->jam_hasil),
                'pemeriksaan' => $row->nm_perawatan,
            ]))
            ->all();
    }

    protected function radiologyObservations(array $encounter): array
    {
        return DB::table('permintaan_radiologi as pr')
            ->join('permintaan_pemeriksaan_radiologi as ppr', 'pr.noorder', '=', 'ppr.noorder')
            ->join('jns_perawatan_radiologi as jpr', 'ppr.kd_jenis_prw', '=', 'jpr.kd_jenis_prw')
            ->join('hasil_radiologi as hr', 'pr.no_rawat', '=', 'hr.no_rawat')
            ->join('satu_sehat_mapping_radiologi as smr', 'jpr.kd_jenis_prw', '=', 'smr.kd_jenis_prw')
            ->leftJoin('satu_sehat_observation_radiologi as sor', function ($join) {
                $join->on('ppr.noorder', '=', 'sor.noorder')
                    ->on('ppr.kd_jenis_prw', '=', 'sor.kd_jenis_prw');
            })
            ->select(
                'pr.noorder',
                'ppr.kd_jenis_prw',
                'hr.tgl_periksa',
                'hr.jam',
                'hr.hasil',
                'jpr.nm_perawatan',
                'smr.code',
                'smr.system',
                'smr.display',
                'sor.id_observation'
            )
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'code' => $row->code,
                'display' => $row->display ?: $row->nm_perawatan,
                'system' => $row->system,
                'hasil' => $row->hasil,
                'datetime' => $this->isoDateTime($row->tgl_periksa, $row->jam),
                'observation_id' => $row->id_observation,
            ]))
            ->all();
    }

    protected function radiologyDiagnosticReports(array $encounter): array
    {
        return DB::table('permintaan_radiologi as pr')
            ->join('permintaan_pemeriksaan_radiologi as ppr', 'pr.noorder', '=', 'ppr.noorder')
            ->join('jns_perawatan_radiologi as jpr', 'ppr.kd_jenis_prw', '=', 'jpr.kd_jenis_prw')
            ->leftJoin('hasil_radiologi as hr', 'pr.no_rawat', '=', 'hr.no_rawat')
            ->leftJoin('satu_sehat_diagnosticreport_radiologi as sdr', function ($join) {
                $join->on('ppr.noorder', '=', 'sdr.noorder')
                    ->on('ppr.kd_jenis_prw', '=', 'sdr.kd_jenis_prw');
            })
            ->select(
                'pr.noorder',
                'ppr.kd_jenis_prw',
                'pr.tgl_hasil',
                'pr.jam_hasil',
                'jpr.nm_perawatan',
                'hr.hasil',
                'sdr.id_diagnosticreport'
            )
            ->where('pr.no_rawat', $encounter['no_rawat'])
            ->get()
            ->map(fn ($row) => $this->clean([
                'noorder' => $row->noorder,
                'kd_jenis_prw' => $row->kd_jenis_prw,
                'patient_ihs' => $encounter['patient_ihs'],
                'patient_name' => $encounter['patient_name'],
                'encounter_id' => $encounter['encounter_id'],
                'code' => 'RAD',
                'display' => $row->nm_perawatan,
                'system' => 'http://loinc.org',
                'datetime' => $this->isoDateTime($row->tgl_hasil, $row->jam_hasil),
                'kesan' => $row->hasil,
                'diagnosticreport_id' => $row->id_diagnosticreport,
            ]))
            ->all();
    }

    protected function compositions(array $encounter): array
    {
        $row = DB::table('resume_pasien as rp')
            ->where('rp.no_rawat', $encounter['no_rawat'])
            ->first();

        if (!$row) {
            return [];
        }

        $sections = [];

        foreach ([
            'Keluhan Utama' => $row->keluhan_utama,
            'Perjalanan Penyakit' => $row->jalannya_penyakit,
            'Pemeriksaan Penunjang' => $row->pemeriksaan_penunjang,
            'Hasil Laborat' => $row->hasil_laborat,
            'Obat Pulang' => $row->obat_pulang,
        ] as $title => $text) {
            if ($this->filled($text)) {
                $sections[] = [
                    'title' => $title,
                    'text' => [
                        'status' => 'generated',
                        'div' => '<div xmlns="http://www.w3.org/1999/xhtml">'.e(nl2br($text)).'</div>',
                    ],
                ];
            }
        }

        return [[
            'composition_id' => $encounter['no_rawat'],
            'patient_ihs' => $encounter['patient_ihs'],
            'patient_name' => $encounter['patient_name'],
            'encounter_id' => $encounter['encounter_id'],
            'doctor_ihs' => $encounter['doctor_ihs'],
            'doctor_name' => $encounter['doctor_name'],
            'datetime' => $encounter['datetime'],
            'title' => 'Resume Medis',
            'code' => '18842-5',
            'display' => 'Discharge summary',
            'system' => 'http://loinc.org',
            'section' => $sections,
        ]];
    }

    protected function isoDateTime($date, $time): ?string
    {
        if (!$date || !$time) {
            return null;
        }

        return date('c', strtotime($date.' '.$time));
    }

    protected function patientIhs(?string $noRkmMedis): ?string
    {
        return app(PatientIHSService::class)->get($noRkmMedis);
    }

    protected function practitionerIhs(?string $kdDokter): ?string
    {
        return app(PractitionerIHSService::class)->get($kdDokter);
    }

    protected function numeric($value): ?float
    {
        if (!$this->filled($value)) {
            return null;
        }

        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (float) $value : null;
    }

    protected function bloodPressureComponents(?string $value): array
    {
        if (!$this->filled($value) || !str_contains($value, '/')) {
            return [null, null];
        }

        [$systolic, $diastolic] = array_pad(explode('/', $value, 2), 2, null);

        return [$this->numeric($systolic), $this->numeric($diastolic)];
    }

    protected function filled($value): bool
    {
        return !($value === null || $value === '');
    }

    protected function clean(array $row): array
    {
        return array_filter($row, fn ($value) => !($value === null || $value === ''));
    }
}
