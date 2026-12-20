<?php

declare(strict_types=1);

namespace App\Features\Workload\Http\Requests;

use App\Features\Workload\DTOs\StartWorkloadData;
use App\Features\Workload\Support\StartWorkloadRules;
use Illuminate\Foundation\Http\FormRequest;

final class StartWorkloadRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return StartWorkloadRules::rules();
    }

    public function toData(): StartWorkloadData
    {
        return StartWorkloadRules::toData($this->validated(), queue_sampling: true);
    }

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'workers' => StartWorkloadRules::DEFAULT_WORKERS,
            'timeout_seconds' => StartWorkloadRules::DEFAULT_TIMEOUT_SECONDS,
        ]);
    }
}
