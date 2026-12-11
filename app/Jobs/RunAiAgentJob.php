<?php

namespace App\Jobs;

use App\Models\AiLog;
use App\Services\AI\AIService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Chạy AI Agent ở nền. Worker: php artisan queue:work
 */
class RunAiAgentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public function __construct(
        public string $agentName,
        public string $referenceType,
        public int $referenceId,
        public array $payload = []
    ) {}

    public function handle(AIService $ai): void
    {
        $ai->run($this->agentName, $this->referenceType, $this->referenceId, $this->payload);
    }

    public function failed(Throwable $e): void
    {
        AiLog::create([
            'reference_type' => $this->referenceType,
            'reference_id' => $this->referenceId,
            'agent_name' => $this->agentName,
            'summary' => 'Phân tích AI thất bại: '.$e->getMessage(),
            'warning_json' => [],
        ]);
    }
}
