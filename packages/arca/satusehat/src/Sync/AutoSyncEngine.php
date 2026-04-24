<?php

namespace Arca\Satusehat\Sync;

use Arca\Satusehat\Pipeline\SatusehatPipeline;

class AutoSyncEngine
{

	public function sync($no_rawat)
	{

		$data = app(ResourceCollector::class)
		->collect($no_rawat);

		app(SatusehatPipeline::class)
		->sync($data);

	}

}