<?php

namespace Arca\Satusehat\Core;

class FhirRetry
{

    public static function run($callback,$retry=3)
    {

        $attempt = 0;

        while($attempt < $retry){

            try{

                return $callback();

            }catch(\Exception $e){

                $attempt++;

                if($attempt >= $retry){
                    throw $e;
                }

                // exponential backoff
                sleep(pow(2,$attempt));

            }

        }

    }

}