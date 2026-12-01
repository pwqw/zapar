<?php

namespace App\Seo\Contracts;

use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;

interface ResolvesSeoMetadata
{
    public function resolve(Request $request): ?SeoMetadata;
}
