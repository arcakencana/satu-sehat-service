<?php

namespace Arca\Satusehat\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

use Arca\Satusehat\Core\FhirResourceFactory;

class SatusehatSendJob implements ShouldQueue
{

    use Queueable;

    protected $resource;
    protected $data;

    public $tries = 3;

    public function __construct($resource,$data)
    {
        $this->resource = $resource;
        $this->data = $data;
    }

    public function handle()
    {

        $service = FhirResourceFactory::make($this->resource);

        $service->send($this->data);

    }

}