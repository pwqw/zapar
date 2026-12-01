<?php

namespace App\Features\PromoBanners\Http\Requests;

use App\Features\PromoBanners\Settings\PromoBannersSettingGroup;
use App\Features\PromoBanners\Validation\BannerRowValidator;
use App\Http\Requests\API\Request;
use Illuminate\Validation\Validator;

class UpdatePromoBannersRequest extends Request
{
    private const array FIELDS = [
        'id',
        'placement',
        'title',
        'body',
        'link_url',
        'link_label',
        'image',
        'qr_mode',
        'qr_image',
        'audience',
        'starts_at',
        'ends_at',
        'enabled',
        'dismissible',
    ];

    /** @inheritdoc */
    public function rules(): array
    {
        return app(PromoBannersSettingGroup::class)->rules();
    }

    /** @inheritdoc */
    public function messages(): array
    {
        return [
            'banners.*.placement.in' => __('promo-banners::messages.invalid_placement'),
            'banners.*.qr_mode.in' => __('promo-banners::messages.invalid_qr_mode'),
            'banners.*.audience.in' => __('promo-banners::messages.invalid_audience'),
        ];
    }

    /** @inheritdoc */
    public function attributes(): array
    {
        $attributes = ['banners' => __('promo-banners::messages.fields.banners')];
        $rows = $this->input('banners');

        if (!is_array($rows)) {
            return $attributes;
        }

        foreach (array_keys($rows) as $index) {
            foreach (self::FIELDS as $field) {
                $attributes["banners.$index.$field"] = sprintf(
                    '%s #%d',
                    __('promo-banners::messages.fields.' . $field),
                    (int) $index + 1,
                );
            }
        }

        return $attributes;
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                BannerRowValidator::validateRows($validator, $this->input('banners'));
            },
        ];
    }
}
