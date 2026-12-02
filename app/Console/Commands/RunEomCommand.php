<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Security\Models\Branch;
use Illuminate\Console\Command;
use RuntimeException;

final class RunEomCommand extends Command
{
    protected $signature = 'closing:eom {branch_id?} {date?} {actor_id=1}';

    protected $description = 'Run EOM processes for one or all active branches';

    public function handle(ClosingPipelineService $service): int
    {
        $date = (string) ($this->argument('date') ?: now()->endOfMonth()->toDateString());
        $actorId = (int) $this->argument('actor_id');
        $branchArg = $this->argument('branch_id');
        $branchIds = $branchArg !== null
            ? [(int) $branchArg]
            : Branch::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($branchIds as $branchId) {
            try {
                $result = $service->runClosingPipeline($date, $branchId, $actorId);
                $this->info("EOM selesai: branch {$branchId} {$date}");
                $this->info("  Status: {$result['status']}, EOM executed: ".($result['eom_executed'] ? 'Yes' : 'No'));
            } catch (RuntimeException $e) {
                $this->error("EOM gagal: branch {$branchId} - {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
