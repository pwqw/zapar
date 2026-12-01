<?php

namespace App\Services\Streamer\Adapters;

use App\Models\Song as Episode;
use App\Services\Network\Network;
use App\Values\RequestedStreamingConfig;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Webmozart\Assert\Assert;

class PodcastStreamerAdapter implements StreamerAdapter
{
    public function __construct(
        private readonly Network $network,
    ) {}

    /** @inheritDoc */
    public function stream(Episode $song, ?RequestedStreamingConfig $config = null): RedirectResponse
    {
        Assert::true($song->isEpisode());

        throw_unless($this->network->isSafeUrl($song->path), NotFoundHttpException::class);

        return response()->redirectTo($song->path);
    }
}
