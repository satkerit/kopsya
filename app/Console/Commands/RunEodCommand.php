<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Closing\ClosingPipelineService;
use App\Domain\Security\Models\Branch;
use Illuminate\Console\Command;
use RuntimeException;

final class RunEodCommand extends Command
{
    protected $signature = 'closing:eod {branch_id?} {date?} {actor_id=1}';

    protected $description = 'Run EOD closing for one or all active branches';

    public function handle(ClosingPipelineService $service): int
    {
        $date = (string) ($this->argument('date') ?: now()->toDateString());
        $actorId = (int) $this->argument('actor_id');
        $branchArg = $this->argument('branch_id');
        $branchIds = $branchArg !== null
            ? [(int) $branchArg]
            : Branch::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($branchIds as $branchId) {
            try {
                $result = $service->runClosingPipeline($date, $branchId, $actorId);
                $this->info("EOD selesai: branch {$branchId} {$date} - Status: {$result['status']}");
            } catch (RuntimeException $e) {
                $this->error("EOD gagal: branch {$branchId} - {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
