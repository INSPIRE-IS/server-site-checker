<?php

namespace App\Services;

use InvalidArgumentException;

class BackupCostAnalysisService
{
    /** @return array<string, mixed> */
    public function analysis(): array
    {
        $assumptions = config('backup-options.assumptions');
        $scenarios = $assumptions['scenarios_gb'];
        $usdToZar = (float) $assumptions['usd_to_zar'];

        $options = collect(config('backup-options.options'))
            ->map(function (array $option) use ($scenarios, $usdToZar): array {
                $option['estimates'] = collect($scenarios)
                    ->mapWithKeys(function (int $gigabytes) use ($option, $usdToZar): array {
                        $cost = $this->monthlyCost($option['model'], $gigabytes, $usdToZar);

                        return [$gigabytes => $cost];
                    })
                    ->all();

                return $option;
            })
            ->all();

        return [
            'reviewed_at' => config('backup-options.reviewed_at'),
            'assumptions' => $assumptions,
            'options' => $options,
        ];
    }

    /** @param array<string, int|float|string> $model @return array{zar: float, native: string} */
    public function monthlyCost(array $model, int $gigabytes, float $usdToZar): array
    {
        $type = $model['type'] ?? null;

        if ($type === 'fixed_zar') {
            $zar = (float) $model['monthly_zar'];

            return ['zar' => $zar, 'native' => 'R'.number_format($zar, 2)];
        }

        $usd = match ($type) {
            'per_tb_usd' => max(0, $gigabytes - (int) ($model['free_gb'] ?? 0)) / 1000 * (float) $model['usd_per_tb'],
            'per_gb_usd' => max(0, $gigabytes - (int) ($model['free_gb'] ?? 0)) * (float) $model['usd_per_gb'],
            'bundle_usd' => (float) $model['base_usd'] + max(0, $gigabytes - (int) $model['included_gb']) * (float) $model['extra_usd_per_gb'],
            'minimum_per_gb_usd' => max($gigabytes, (int) $model['minimum_gb']) * (float) $model['usd_per_gb'],
            default => throw new InvalidArgumentException('Unsupported backup cost model.'),
        };

        return [
            'zar' => round($usd * $usdToZar, 2),
            'native' => '$'.number_format($usd, 2),
        ];
    }
}
