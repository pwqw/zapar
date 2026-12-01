<?php

namespace App\Features\PromoBanners\Settings;

use App\Features\PromoBanners\Rules\SafeBannerLink;
use App\Features\PromoBanners\Rules\ValidBannerImage;
use App\Features\PromoBanners\Services\PromoBannerRepository;
use App\Features\PromoBanners\Services\PromoBannerWriter;
use App\Features\PromoBanners\Values\Banner;
use App\Features\PromoBanners\Values\BannerDate;
use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;

class PromoBannersSettingGroup implements SettingGroup
{
    public function __construct(
        private readonly PromoBannerRepository $repository,
        private readonly PromoBannerWriter $writer,
    ) {}

    public function key(): string
    {
        return 'promo-banners';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'banners' => [Rule::present(), Rule::array()],
            'banners.*.id' => [Rule::nullable(), Rule::string(), Rule::ulid()],
            'banners.*.placement' => [Rule::required(), Rule::string(), Rule::in(Banner::PLACEMENTS)],
            'banners.*.title' => [Rule::required(), Rule::string()->max(120)],
            'banners.*.body' => [Rule::required(), Rule::string()->max(1000)],
            'banners.*.link_url' => [Rule::nullable(), Rule::string()->max(2048), new SafeBannerLink()],
            'banners.*.link_label' => [Rule::nullable(), Rule::string()->max(60)],
            'banners.*.image' => [Rule::nullable(), Rule::string(), new ValidBannerImage()],
            'banners.*.qr_mode' => [Rule::nullable(), Rule::string(), Rule::in(Banner::QR_MODES)],
            'banners.*.qr_image' => [Rule::nullable(), Rule::string(), new ValidBannerImage()],
            'banners.*.audience' => [Rule::nullable(), Rule::string(), Rule::in(Banner::AUDIENCES)],
            'banners.*.starts_at' => [Rule::nullable(), Rule::date()->format(BannerDate::FORMAT)],
            'banners.*.ends_at' => [Rule::nullable(), Rule::date()->format(BannerDate::FORMAT)],
            'banners.*.enabled' => [Rule::nullable(), Rule::boolean()],
            'banners.*.dismissible' => [Rule::nullable(), Rule::boolean()],
        ];
    }

    /** @inheritdoc */
    public function read(): array
    {
        $banners = array_map(static fn (Banner $banner): array => $banner->toArray(), $this->repository->all());

        return ['banners' => $banners];
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        $rows = $payload['banners'] ?? [];

        $this->writer->replace(is_array($rows) ? $rows : []);
    }
}
