<?php

namespace Arca\Satusehat\Core;

class FhirValidator
{

    public static function required($data,$fields)
    {

        foreach($fields as $field){

            if(!isset($data[$field]) || !$data[$field]){

                throw new \Exception("Field $field wajib diisi");

            }

        }

    }

}