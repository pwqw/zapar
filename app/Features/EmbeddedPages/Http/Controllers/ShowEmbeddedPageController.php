<?php

namespace App\Features\EmbeddedPages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ShowEmbeddedPageController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function __invoke(string $slug): JsonResponse
    {
        /** @var list<array{title: string, slug: string, embed_url: ?string, back_url: ?string}> $pages */
        $pages = $this->settingService->settingGroup('embedded-pages')->read()['pages'];

        foreach ($pages as $page) {
            if ($page['slug'] === $slug) {
                return response()->json($page);
            }
        }

        return response()->json(['message' => 'Embedded page not found.'], Response::HTTP_NOT_FOUND);
    }
}
