<?php

namespace App\Features\PromoBanners\Http\Controllers;

use App\Features\PromoBanners\Services\PromoBannerRepository;
use App\Features\PromoBanners\Services\PromoBannerResolver;
use App\Features\PromoBanners\Values\Banner;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;

class ListPromoBannersController extends Controller
{
    public function __construct(
        private readonly PromoBannerRepository $repository,
        private readonly PromoBannerResolver $resolver,
    ) {}

    /**
     * The visitor is resolved on every dispatch: the route keeps one controller instance for the
     * whole process, so a request-bound user cannot live on the constructor.
     *
     * @param User|null $user
     */
    public function __invoke(?Authenticatable $user): JsonResponse
    {
        $visitor = $user instanceof User ? $user : null;
        $isAuthenticated = $visitor !== null && !$visitor->isAnonymous();

        $banners = $this->resolver->resolve($this->repository->all(), $isAuthenticated, now());

        return response()->json([
            'banners' => array_map(static fn (Banner $banner): array => $banner->toRuntimeArray(), $banners),
        ]);
    }
}
