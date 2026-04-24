<?php

namespace Arca\Satusehat\Sync;

use Arca\Satusehat\Facades\Satusehat;

class SyncManager
{

    public function encounter($rows)
    {

        foreach($rows as $row){

            Satusehat::queue('encounter',$row);

        }

    }

    public function observation($rows)
    {

        foreach($rows as $row){

            Satusehat::queue('observation',$row);

        }

    }

    public function condition($rows)
    {

        foreach($rows as $row){

            Satusehat::queue('condition',$row);

        }

    }

}