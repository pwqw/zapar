<?php

namespace App\Features\Auth\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\Auth\Http\Requests\IndexLegalAcceptancesRequest;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Repositories\ConsentRepository;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class LegalAcceptancesController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly ConsentRepository $repository,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(IndexLegalAcceptancesRequest $request): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $validated = $request->validated();
        $email = $validated['email'] ?? null;
        $perPage = $validated['per_page'] ?? 20;

        $acceptances = $this->repository->paginateAcceptances(
            is_string($email) ? $email : null,
            is_numeric($perPage) ? (int) $perPage : 20,
        );

        $acceptances->through(static fn (ConsentAcceptance $acceptance): array => [
            'id' => $acceptance->id,
            'account' => [
                'id' => $acceptance->user->id,
                'name' => $acceptance->user->name,
                'email' => $acceptance->user->email,
            ],
            'document' => $acceptance->document->toApiValue(),
            'version' => $acceptance->version,
            'source' => $acceptance->source->toApiValue(),
            'accepted_at' => $acceptance->accepted_at->toIso8601String(),
        ]);

        return response()->json($acceptances);
    }
}
