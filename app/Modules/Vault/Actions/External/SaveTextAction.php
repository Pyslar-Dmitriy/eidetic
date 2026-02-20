<?php

namespace App\Modules\Vault\Actions\External;

use App\Modules\Extractor\Jobs\AnalyzeSavedItemJob;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Enums\SourceType;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Models\Text;
use App\Modules\Vault\DTO\SaveTextDTO;
use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

final readonly class SaveTextAction
{
    public function execute(SaveTextDTO $data, Authenticatable $user): ?SavedItem
    {
        DB::beginTransaction();
        try {
            $contentHash = hash('sha256', $data->getContent());
            $savedItem = $this->checkExisting($contentHash, $user->getkey());

            if ($savedItem) {
                return $savedItem;
            }

            $text = Text::create([
                'user_id'      => $user->getKey(),
                'content'      => $data->getContent(),
                'type'         => $data->getContentType(),
                'render_mode'  => $data->getRenderMode(),
            ]);

            $savedItem = SavedItem::firstOrCreate(
                [
                    'user_id'      => $user->getKey(),
                    'source_type'  => SourceType::TEXT->value,
                    'source_id'    => $text->getKey(),
                ],
                [
                    'url' => $data->getPageUrl(),
                    'content_hash' => $contentHash,
                    'analysis_status' => AnalysisStatus::PENDING->value,
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            //TODO process exception

            return null;
        }
        DB::commit();

        AnalyzeSavedItemJob::dispatch($savedItem);

        return $savedItem;
    }

    private function checkExisting(string $hash, int $userId): ?SavedItem
    {
        return SavedItem::where('content_hash', $hash)->where('user_id', $userId)->first();
    }
}
