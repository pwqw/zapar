<?php

namespace App\Features\Encyclopedia\Http\Controllers;

use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Features\Encyclopedia\Services\EncyclopediaEntryService;
use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EncyclopediaController extends Controller
{
    public function __construct(
        private readonly EncyclopediaEntryService $service,
    ) {}

    public function showArtist(Artist $artist, Request $request)
    {
        return $this->respond($artist, $request, $this->service->entryFor($artist), 'ok');
    }

    public function showAlbum(Album $album, Request $request)
    {
        return $this->respond($album, $request, $this->service->entryFor($album), 'ok');
    }

    public function loadArtist(Artist $artist, Request $request)
    {
        $this->authorize('manageEncyclopedia', $artist);

        $entry = $this->service->load($artist);

        return $this->respond($artist, $request, $entry, $entry ? 'ok' : 'no_results');
    }

    public function loadAlbum(Album $album, Request $request)
    {
        $this->authorize('manageEncyclopedia', $album);

        $entry = $this->service->load($album);

        return $this->respond($album, $request, $entry, $entry ? 'ok' : 'no_results');
    }

    public function clearArtist(Artist $artist)
    {
        $this->authorize('manageEncyclopedia', $artist);

        $this->service->clear($artist);

        return response()->noContent();
    }

    public function clearAlbum(Album $album)
    {
        $this->authorize('manageEncyclopedia', $album);

        $this->service->clear($album);

        return response()->noContent();
    }

    private function respond(
        Artist|Album $entity,
        Request $request,
        ?EncyclopediaEntry $entry,
        string $status,
    ): JsonResponse {
        /** @var User|null $user */
        $user = $request->user();

        return response()->json([
            'own_description' => $entity->description,
            'eligible' => $this->service->isEligible($entity),
            'provider_configured' => $this->service->isProviderConfigured(),
            'can_manage' => $user?->can('manageEncyclopedia', $entity) ?? false,
            'entry' => $entry ? $this->service->presentEntry($entry) : null,
            'status' => $status,
        ]);
    }
}
