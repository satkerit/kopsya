<?php

declare(strict_types=1);

namespace App\Domain\Parameter;

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Domain\Parameter\Exceptions\ParameterNotFound;
use App\Domain\Parameter\Models\BranchParameterOverride;
use App\Domain\Parameter\Models\SystemParameter;
use Illuminate\Cache\CacheManager;

/**
 * Single source of truth for every business rule value (AGENTS.md §3.B.1).
 * Resolution order: branch override -> system value -> caller default.
 *
 * Cached under the `core_system_parameters` tag so an approved change can
 * invalidate the whole group at once without tracking individual keys.
 */
final class ParameterService
{
    public const CACHE_TAG = 'core_system_parameters';

    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(private readonly CacheManager $cache) {}

    public function get(string $key, ?int $branchId = null, mixed $default = null): mixed
    {
        /** @var array{value: string, type: ParameterDataType}|null $entry */
        $entry = $this->cache->tags([self::CACHE_TAG])->remember(
            $this->cacheKey($key, $branchId),
            self::CACHE_TTL_SECONDS,
            fn (): ?array => $this->load($key, $branchId),
        );

        if ($entry === null) {
            if ($default !== null) {
                return $default;
            }

            throw ParameterNotFound::forKey($key);
        }

        return $this->cast($entry['value'], $entry['type']);
    }

    public function flush(): void
    {
        $this->cache->tags([self::CACHE_TAG])->flush();
    }

    /**
     * @return array{value: string, type: ParameterDataType}|null
     */
    private function load(string $key, ?int $branchId): ?array
    {
        $parameter = SystemParameter::query()
            ->where('param_key', $key)
            ->first(['id', 'data_type', 'current_value', 'is_branch_overridable']);

        if ($parameter === null) {
            return null;
        }

        $value = $parameter->current_value;

        if ($branchId !== null && $parameter->is_branch_overridable) {
            $override = BranchParameterOverride::query()
                ->where('parameter_id', $parameter->id)
                ->where('branch_id', $branchId)
                ->value('override_value');

            if ($override !== null) {
                $value = (string) $override;
            }
        }

        return ['value' => $value, 'type' => $parameter->data_type];
    }

    private function cast(string $value, ParameterDataType $type): mixed
    {
        return match ($type) {
            ParameterDataType::STRING, ParameterDataType::COA_ID => $value,
            ParameterDataType::INTEGER => (int) $value,
            // bcmath keeps monetary percentages exact: never a float (AGENTS.md §3.A.2).
            ParameterDataType::DECIMAL => bcadd($value, '0', 2),
            ParameterDataType::BOOLEAN => filter_var($value, FILTER_VALIDATE_BOOL),
            ParameterDataType::JSON => json_decode($value, true, 512, JSON_THROW_ON_ERROR),
        };
    }

    private function cacheKey(string $key, ?int $branchId): string
    {
        return sprintf('parameter:%s:%s', $key, $branchId ?? 'system');
    }
}
