<?php

namespace Arca\Satusehat\Sync;

use Illuminate\Support\Facades\DB;

class SyncTracker
{

    public static function exists($table,$key)
    {

        return DB::table($table)
            ->where('reference_id',$key)
            ->exists();

    }

    public static function save($table,$key,$satusehatId)
    {

        DB::table($table)->insert([

            'reference_id'=>$key,
            'satusehat_id'=>$satusehatId,
            'created_at'=>now()

        ]);

    }

}