<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Pipelines\Profile\Pipes\ClearProfileCachePipe;
use App\Pipelines\Profile\Pipes\UpdateProfileDataPipe;
use App\Pipelines\Profile\ProfileUpdatePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Pipeline\Pipeline;

class ProfileController extends Controller
{
    public function __construct(
        private readonly Pipeline $pipeline
    ) {}

    /**
     * Actualiza la información del perfil del usuario autenticado.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        try {
            $payload = new ProfileUpdatePayload(
                user: $request->user(),
                data: $request->validated()
            );

            $result = $this->pipeline
                ->send($payload)
                ->through([
                    UpdateProfileDataPipe::class,
                    ClearProfileCachePipe::class,
                ])
                ->thenReturn();

            return response()->json($result->result, 200);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 500);
        }
    }
}
