<?php

namespace Arca\Satusehat\Sync;

class SyncScheduler
{

    public function run($resources)
    {

        foreach($resources as $resource){

            app(SyncManager::class)->$resource(
                $this->fetch($resource)
            );

        }

    }

    protected function fetch($resource)
    {

        // diisi oleh SIMRS

        return [];

    }

}