<?php

namespace App\Features\ShareMetadata\Http\Controllers;

use App\Features\ShareMetadata\Seo\ResourceExistence;
use App\Features\ShareMetadata\Seo\ResourcePath;
use App\Features\ShareMetadata\Seo\ShareMetadataResolver;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Demo\IndexController as DemoIndexController;
use App\Http\Controllers\IndexController;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ShareShellController extends Controller
{
    public function __construct(
        private readonly ShareMetadataResolver $resolver,
        private readonly ResourceExistence $resourceExistence,
        private readonly Container $container,
    ) {}

    public function __invoke(Request $request)
    {
        $response = $this->renderShell();

        if (!$response instanceof View) {
            return $response;
        }

        $metadata = $this->resolver->resolve($request);

        if ($metadata?->indexable === true) {
            return $response;
        }

        $resourcePath = ResourcePath::fromRequest($request);

        if ($request->user() !== null && $resourcePath !== null && $this->resourceExistence->exists($resourcePath)) {
            return $response;
        }

        return response()->view($response->name(), $response->getData(), Response::HTTP_NOT_FOUND);
    }

    private function renderShell(): mixed
    {
        $controller = config('koel.misc.demo') ? DemoIndexController::class : IndexController::class;

        return $this->container->call($controller);
    }
}
