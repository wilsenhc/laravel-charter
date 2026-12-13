<?php

declare(strict_types=1);

use App\Models\ApplicationService;
use DirectoryTree\Operations\Operation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

return new class extends Operation
{
    /**
     * Align historical rows with the canonical service names used by the
     * Service registry. The earlier `pgsql` -> `postgres` rename already ran.
     *
     * @var array<string, string>
     */
    private const array RENAMES = [
        'mongo' => 'mongodb',
    ];

    public function handle(Command $command): void
    {
        DB::transaction(function () use ($command): void {
            foreach (self::RENAMES as $from => $to) {
                $old = ApplicationService::where('name', $from)->first();

                DB::table('application_stats')
                    ->where('database_driver', $from)
                    ->update(['database_driver' => $to]);

                if ($old === null) {
                    $command->line("Skipped {$from}: no service row.");

                    continue;
                }

                $new = ApplicationService::where('name', $to)->first();
                $statIds = DB::table('application_stat_services')
                    ->where('service_id', $old->id)
                    ->pluck('stat_id');

                if ($new === null) {
                    $old->update(['name' => $to]);
                } else {
                    foreach ($statIds as $statId) {
                        DB::table('application_stat_services')->insertOrIgnore([
                            'stat_id' => $statId,
                            'service_id' => $new->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('application_stat_services')->where('service_id', $old->id)->delete();
                    $old->delete();
                }

                $command->info("Renamed {$from} to {$to} ({$statIds->count()} stats).");
            }
        });
    }
};
