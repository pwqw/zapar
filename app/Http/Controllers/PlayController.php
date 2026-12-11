<?php

namespace App\Http\Controllers;

use App\Http\Requests\SongPlayRequest;
use App\Models\User;
use App\Repositories\SongRepository;
use App\Services\Streamer\Streamer;
use App\Values\RequestedStreamingConfig;
use Illuminate\Contracts\Auth\Authenticatable;

class PlayController extends Controller
{
    public function __construct(
        private readonly SongRepository $songRepository,
    ) {}

    /**
     * @param User $user
     * @param ?bool $transcode Still accepted from legacy URLs and ignored: the stored file is always served as is.
     */
    public function __invoke(Authenticatable $user, SongPlayRequest $request, string $songId, ?bool $transcode = null)
    {
        $song = $this->songRepository->getOneWithoutRelations($songId);

        if ($song->isEpisode()) {
            $song->load('podcast');
        }

        $this->authorize('access', $song);

        return (new Streamer(song: $song, config: RequestedStreamingConfig::make(
            startTime: (float) $request->time,
            streamOriginal: true,
        )))->stream();
    }
}
