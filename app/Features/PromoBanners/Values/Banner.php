<?php

namespace App\Features\PromoBanners\Values;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

final readonly class Banner
{
    public const array PLACEMENTS = ['about_modal', 'footer_bar'];

    public const array AUDIENCES = ['all', 'guests', 'authenticated'];

    public const array QR_MODES = ['none', 'generated', 'uploaded'];

    private function __construct(
        public string $id,
        public string $placement,
        public string $title,
        public string $body,
        public ?string $linkUrl,
        public ?string $linkLabel,
        public ?string $image,
        public string $qrMode,
        public ?string $qrImage,
        public string $audience,
        public ?CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public bool $enabled,
        public bool $dismissible,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function make(array $data): self
    {
        $row = BannerData::make($data);

        return new self(
            id: $row->text('id'),
            placement: $row->text('placement'),
            title: $row->text('title'),
            body: $row->text('body'),
            linkUrl: $row->nullableText('link_url'),
            linkLabel: $row->nullableText('link_label'),
            image: $row->nullableText('image'),
            qrMode: $row->oneOf('qr_mode', self::QR_MODES, 'none'),
            qrImage: $row->nullableText('qr_image'),
            audience: $row->oneOf('audience', self::AUDIENCES, 'all'),
            startsAt: $row->date('starts_at'),
            endsAt: $row->date('ends_at'),
            enabled: $row->boolean('enabled', false),
            dismissible: $row->boolean('dismissible', true),
        );
    }

    /**
     * The row as persisted in the settings group.
     *
     * @return array{
     *     id: string,
     *     placement: string,
     *     title: string,
     *     body: string,
     *     link_url: ?string,
     *     link_label: ?string,
     *     image: ?string,
     *     qr_mode: string,
     *     qr_image: ?string,
     *     audience: string,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     enabled: bool,
     *     dismissible: bool,
     * }
     */
    public function toStorageArray(): array
    {
        return [
            'id' => $this->id,
            'placement' => $this->placement,
            'title' => $this->title,
            'body' => $this->body,
            'link_url' => $this->linkUrl,
            'link_label' => $this->linkLabel,
            'image' => $this->image,
            'qr_mode' => $this->qrMode,
            'qr_image' => $this->qrImage,
            'audience' => $this->audience,
            'starts_at' => BannerDate::format($this->startsAt),
            'ends_at' => BannerDate::format($this->endsAt),
            'enabled' => $this->enabled,
            'dismissible' => $this->dismissible,
        ];
    }

    /**
     * The row as exposed to the settings screen.
     *
     * @return array{
     *     id: string,
     *     placement: string,
     *     title: string,
     *     body: string,
     *     link_url: ?string,
     *     link_label: ?string,
     *     image: ?string,
     *     image_url: ?string,
     *     qr_mode: string,
     *     qr_image: ?string,
     *     qr_image_url: ?string,
     *     audience: string,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     enabled: bool,
     *     dismissible: bool,
     *     content_version: string,
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'placement' => $this->placement,
            'title' => $this->title,
            'body' => $this->body,
            'link_url' => $this->linkUrl,
            'link_label' => $this->linkLabel,
            'image' => $this->image,
            'image_url' => self::publicUrl($this->image),
            'qr_mode' => $this->qrMode,
            'qr_image' => $this->qrImage,
            'qr_image_url' => self::publicUrl($this->qrImage),
            'audience' => $this->audience,
            'starts_at' => BannerDate::format($this->startsAt),
            'ends_at' => BannerDate::format($this->endsAt),
            'enabled' => $this->enabled,
            'dismissible' => $this->dismissible,
            'content_version' => $this->contentVersion(),
        ];
    }

    /**
     * The row as exposed to every visitor.
     *
     * @return array{
     *     id: string,
     *     placement: string,
     *     title: string,
     *     body: string,
     *     link_url: ?string,
     *     link_label: ?string,
     *     image_url: ?string,
     *     qr_mode: string,
     *     qr_image_url: ?string,
     *     content_version: string,
     *     dismissible: bool,
     * }
     */
    public function toRuntimeArray(): array
    {
        return [
            'id' => $this->id,
            'placement' => $this->placement,
            'title' => $this->title,
            'body' => $this->body,
            'link_url' => $this->linkUrl,
            'link_label' => $this->linkLabel,
            'image_url' => self::publicUrl($this->image),
            'qr_mode' => $this->qrMode,
            'qr_image_url' => self::publicUrl($this->qrImage),
            'content_version' => $this->contentVersion(),
            'dismissible' => $this->dismissible,
        ];
    }

    public function contentVersion(): string
    {
        return sha1(implode('|', [
            $this->placement,
            $this->title,
            $this->body,
            $this->linkUrl ?? '',
            $this->linkLabel ?? '',
            $this->image ?? '',
            $this->qrMode,
            $this->qrImage ?? '',
        ]));
    }

    private static function publicUrl(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return URL::isValidUrl($value) ? $value : image_storage_url($value);
    }
}
