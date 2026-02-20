<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Vault\Requests\SaveTextRequest;
use App\Modules\Vault\Resources\SavedItemResource;
use App\Modules\Vault\Actions\External\SaveTextAction;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SaveTextController
{
    /**
     * @throws Exception
     */
    public function __invoke(SaveTextRequest $request, SaveTextAction $action): JsonResponse
    {
        $data = $request->getDTO();
        $user = Auth::user();

        $savedItem = $action->execute($data, $user);

        return (new SavedItemResource($savedItem->load(['tags', 'categories', 'source'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
