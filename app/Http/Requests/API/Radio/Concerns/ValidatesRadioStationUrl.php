<?php

namespace App\Http\Requests\API\Radio\Concerns;

use App\Models\RadioStation;
use App\Rules\HasAudioContentType;
use App\Rules\SafeUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ValidatesRadioStationUrl
{
}
