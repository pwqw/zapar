<?php

namespace App\Services;

use App\Models\RadioStation;
use App\Models\User;
use App\Repositories\RadioStationRepository;
use App\Services\Image\ImageStorage;
use App\Services\Radio\RadioMediaSources;
use App\Services\Radio\RadioStationOriginResolver;
use App\Values\Radio\RadioStationCreateData;
use App\Values\Radio\RadioStationUpdateData;

class RadioService
{
    public function __construct(
        private readonly RadioStationRepository $repository,
        private readonly ImageStorage $imageStorage,
        private readonly RadioStationOriginResolver $originResolver,
        private readonly RadioMediaSources $mediaSources,
    ) {}

    public function createRadioStation(RadioStationCreateData $dto, User $user): RadioStation
    {
        $logoFileName = $this->imageStorage->storeOptionalImage($dto->logo)->fileName;

        /** @var RadioStation $station */
        $station = $user->radioStations()->create([
            'url' => $dto->url,
            'name' => $dto->name,
            'logo' => $logoFileName,
            'description' => $dto->description,
            'is_public' => $dto->isPublic,
            'homepage_url' => $dto->homepageUrl,
            'stream_origins' => $this->originResolver->resolve($dto->url),
        ]);

        $this->mediaSources->invalidate();

        return $this->repository->findOneWithUserContext($station->id, $user);
    }

    public function updateRadioStation(RadioStation $radioStation, RadioStationUpdateData $dto): RadioStation
    {
        $data = $this->imageStorage->storeOptionalImage($dto->logo)->applyToAttributes([
            'url' => $dto->url,
            'name' => $dto->name,
            'description' => $dto->description,
            'homepage_url' => $dto->homepageUrl,
        ], 'logo');

        if ($dto->isPublic !== null) {
            $data['is_public'] = $dto->isPublic;
        }

        if ($radioStation->url !== $dto->url || !$radioStation->stream_origins) {
            $data['stream_origins'] = $this->originResolver->resolve($dto->url);
        }

        $radioStation->update($data);

        $this->mediaSources->invalidate();

        return $this->repository->findOneWithUserContext($radioStation->id, $radioStation->user);
    }

    public function deleteRadioStation(RadioStation $radioStation): void
    {
        $radioStation->delete();

        $this->mediaSources->invalidate();
    }

    public function deleteRadioStationsByUser(User $user): void
    {
        $user
            ->loadMissing('radioStations')
            ->radioStations->each(static fn (RadioStation $station) => $station->delete());

        $this->mediaSources->invalidate();
    }
}
