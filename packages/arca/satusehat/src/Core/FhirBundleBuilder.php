<?php

namespace Arca\Satusehat\Core;

class FhirBundleBuilder
{

    protected $entries = [];

    public function add($resource,$payload)
    {

        $this->entries[] = [

            "resource"=>$payload,

            "request"=>[
                "method"=>"POST",
                "url"=>ltrim($resource,'/')
            ]

        ];

    }

    public function build()
    {

        return [

            "resourceType"=>"Bundle",

            "type"=>"transaction",

            "entry"=>$this->entries

        ];

    }

    public function count()
    {
        return count($this->entries);
    }

    public function reset()
    {
        $this->entries = [];
    }

}