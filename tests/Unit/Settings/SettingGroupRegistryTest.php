<?php

namespace Tests\Unit\Settings;

use App\Exceptions\SettingGroupNotFoundException;
use App\Settings\SettingGroupRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeSettingGroup;
use Tests\TestCase;

class SettingGroupRegistryTest extends TestCase
{
    #[Test]
    public function returnAnAddedGroup(): void
    {
        $group = new FakeSettingGroup('fake');
        $registry = new SettingGroupRegistry();

        $registry->add($group);

        self::assertSame($group, $registry->get('fake'));
    }

    #[Test]
    public function listEveryGroupKeyedByItsKey(): void
    {
        $first = new FakeSettingGroup('first');
        $second = new FakeSettingGroup('second');
        $registry = new SettingGroupRegistry();

        $registry->add($first);
        $registry->add($second);

        self::assertSame(['first' => $first, 'second' => $second], $registry->all());
    }

    #[Test]
    public function failToGetAnUnknownGroup(): void
    {
        $this->expectException(SettingGroupNotFoundException::class);

        (new SettingGroupRegistry())->get('missing');
    }
}
