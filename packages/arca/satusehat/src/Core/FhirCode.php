<?php

namespace Arca\Satusehat\Core;

class FhirCode
{

    public static function loinc($code,$display)
    {

        return [

            "system"=>"http://loinc.org",

            "code"=>$code,

            "display"=>$display

        ];

    }

    public static function snomed($code,$display)
    {

        return [

            "system"=>"http://snomed.info/sct",

            "code"=>$code,

            "display"=>$display

        ];

    }

}