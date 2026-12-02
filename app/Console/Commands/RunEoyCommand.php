<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Security\Models\Branch;
use Illuminate\Console\Command;
use RuntimeException;

final class RunEoyCommand extends Command
{
    protected $signature = 'closing:eoy {branch_id?} {date?} {actor_id=1}';

    protected $description = 'Run EOY closing for one or all active branches';

    public function handle(ClosingPipelineService $service): int
    {
        $date = (string) ($this->argument('date') ?: now()->endOfYear()->toDateString());
        $actorId = (int) $this->argument('actor_id');
        $branchArg = $this->argument('branch_id');
        $branchIds = $branchArg !== null
            ? [(int) $branchArg]
            : Branch::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($branchIds as $branchId) {
            try {
                $result = $service->runClosingPipeline($date, $branchId, $actorId);
                $this->info("EOY selesai: branch {$branchId} {$date}");
                $this->info("  Status: {$result['status']}, EOY executed: ".($result['eoy_executed'] ? 'Yes' : 'No'));
            } catch (RuntimeException $e) {
                $this->error("EOY gagal: branch {$branchId} - {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
