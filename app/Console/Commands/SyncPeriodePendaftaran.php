<?php

namespace App\Console\Commands;

use App\Services\PeriodeService;
use Illuminate\Console\Command;

class SyncPeriodePendaftaran extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipas:sync-periode';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi status periode pendaftaran sidang secara otomatis berdasarkan tanggal.';

    public function handle(PeriodeService $periodeService): int
    {
        $result = $periodeService->syncAutomaticStatuses();

        $this->info("Sinkronisasi periode selesai: {$result['opened']} dibuka, {$result['closed']} ditutup.");

        return self::SUCCESS;
    }
}
