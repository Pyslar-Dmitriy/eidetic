<?php

namespace App\Modules\Extractor\Jobs;

use App\Modules\Extractor\Services\LLMService;
use App\Modules\Vault\Actions\Internal\UpdateSavedItemWithReportData;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Models\SavedItem;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyzeSavedItemJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private SavedItem $savedItem)
    {
    }

    public function handle(LLMService $LLMService, UpdateSavedItemWithReportData $action): void
    {
        $savedItem = $this->savedItem;
        $savedItem->update(['analysis_status' => AnalysisStatus::PROCESSING]);

        DB::beginTransaction();
        try {
            $report = $LLMService->analyze($savedItem);

            $action->execute($savedItem, $report);

            DB::commit();
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            DB::rollBack();
            $savedItem->update(['analysis_status' => AnalysisStatus::FAILED]);

            return;
        }
    }
}
