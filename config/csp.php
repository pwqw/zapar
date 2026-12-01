<?php

$parseSources = static fn (mixed $sources): array => array_values(array_filter(
    array_map(static fn (mixed $source): string => trim((string) $source), explode(',', (string) $sources)),
    static fn (string $source): bool => $source !== '',
));

return [
    'enabled' => env('CSP_ENABLED', false),
    'report_only' => env('CSP_REPORT_ONLY', true),
    'frame_ancestors' => $parseSources(env('CSP_FRAME_ANCESTORS', "'self'")),

    /*
     * Only a request to a real `/embed/*` path can be recognized on the server, and that path is
     * emitted by the client only with CLEAN_URLS=true. With hash URLs the embed lives at
     * `/#/embed/...`, the server sees `/` and this list is never used: the response keeps
     * `frame_ancestors`. Operators enforcing the policy with hash-URL embeds must widen
     * `CSP_FRAME_ANCESTORS` instead.
     */
    'embed_frame_ancestors' => $parseSources(env('CSP_EMBED_FRAME_ANCESTORS', '*')),

    /*
     * Radio streaming needs the origins of the visible stations in `media-src`. Every origin
     * costs a header byte and a source to keep honest, so cap the list; it never goes below 8.
     */
    'media_src_max_origins' => max(8, (int) env('CSP_MEDIA_SRC_MAX_ORIGINS', 30)),
];
