<?php

namespace Arca\Satusehat\Validator;

class PayloadValidator
{

    public static function checkPatient($data)
    {

        if(empty($data['patient'])){
            throw new \Exception('Patient IHS kosong');
        }

    }

    public static function checkEncounter($data)
    {

        if(empty($data['encounter'])){
            throw new \Exception('Encounter ID kosong');
        }

    }

}