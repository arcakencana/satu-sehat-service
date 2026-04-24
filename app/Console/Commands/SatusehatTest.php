<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Arca\Satusehat\Core\FhirPayloadMapper;
use Arca\Satusehat\Resources\Encounter;

class SatusehatTest extends Command
{

    protected $signature = 'satusehat:test';

    protected $description = 'Test SATUSEHAT SDK';

    public function handle()
    {

        $this->info('Testing SATUSEHAT SDK...');

        $data = [

            'no_rawat' => 'TEST-'.time(),

            'patient' => 'P00000000001',

            'doctor' => '10000000001',

            'datetime' => now()->toIso8601String(),

            'class' => 'AMB'

        ];

        try{

            $id = app(\Arca\Satusehat\Resources\Encounter::class)
            ->send($data);

            $this->info('Encounter created: '.$id);

        }catch(\Throwable $e){

            dd($e);

        }

    }

}