<?php

namespace App\Features\Encyclopedia\Services;

use App\Services\Image\ImageStorage;
use App\Services\Network\SafeHttp;
use Illuminate\Support\Uri;
use Throwable;

class EncyclopediaImageDownloader
{
    private const int MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly SafeHttp $http,
        private readonly ImageStorage $imageStorage,
    ) {}

    public function download(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        try {
            if (!in_array(Uri::of($url)->scheme(), ['http', 'https'], true)) {
                return null;
            }

            $response = $this->http->get($url, [
                'User-Agent' => http_user_agent(),
                'Accept' => 'image/*',
            ]);

            if (!$response->successful() || (int) $response->header('Content-Length') > self::MAX_BYTES) {
                return null;
            }

            if (!str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                return null;
            }

            $body = $response->body();

            if ($body === '' || strlen($body) > self::MAX_BYTES) {
                return null;
            }

            return $this->imageStorage->storeImage($body);
        } catch (Throwable) {
            return null;
        }
    }
}
