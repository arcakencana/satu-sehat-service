<?php

namespace App\Console\Commands;

use Arca\Satusehat\Pipeline\SatusehatPipeline;
use Illuminate\Console\Command;

class SatusehatSyncCommand extends Command
{
    protected $signature = 'satusehat:sync {no_rawat?} {--date=} {--limit=10} {--dry-run}';

    protected $description = 'Sync data Khanza ke SATUSEHAT berdasarkan no_rawat atau tanggal registrasi';

    public function handle()
    {
        $noRawat = $this->argument('no_rawat');
        $date = $this->option('date');
        $limit = (int) $this->option('limit');
        $dryRun = (bool) $this->option('dry-run');

        $visits = $noRawat
            ? collect([(object) ['no_rawat' => $noRawat]])
            : app(\App\Services\Khanza\EncounterService::class)->get($date, $limit);

        if ($visits->isEmpty()) {
            $this->warn('Tidak ada kunjungan yang ditemukan.');
            return self::SUCCESS;
        }

        foreach ($visits as $visit) {
            $payload = app(\App\Services\Khanza\VisitResourceCollector::class)
                ->collect($visit->no_rawat);

            if (empty($payload)) {
                $this->warn("Data kunjungan {$visit->no_rawat} tidak ditemukan.");
                continue;
            }

            if ($dryRun) {
                $counts = collect($payload)
                    ->map(fn ($rows) => is_array($rows) ? count($rows) : 0)
                    ->filter(fn ($count) => $count > 0)
                    ->map(fn ($count, $resource) => "{$resource}: {$count}")
                    ->implode(', ');

                $this->line("{$visit->no_rawat} => {$counts}");
                continue;
            }

            app(SatusehatPipeline::class)->sync($payload);
            $this->info("Sync selesai untuk {$visit->no_rawat}");
        }

        return self::SUCCESS;

    }

}
