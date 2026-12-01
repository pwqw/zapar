<?php

namespace Tests\Unit\Services\License;

use App\Services\License\Contracts\LicenseServiceInterface;
use App\Services\License\ForcedPlusLicenseService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ForcedPlusLicenseServiceTest extends TestCase
{
    #[Test]
    public function reportsPlusRegardlessOfTheWrappedLicense(): void
    {
        $service = new ForcedPlusLicenseService($this->createMock(LicenseServiceInterface::class));

        self::assertTrue($service->isPlus());
        self::assertFalse($service->isCommunity());
        self::assertTrue($service->isForced());
    }

    #[Test]
    public function hidesTheLicenseStatusWithoutCallingTheWrappedService(): void
    {
        $wrappedService = $this->createMock(LicenseServiceInterface::class);
        $wrappedService->expects(self::never())->method('getStatus');

        $service = new ForcedPlusLicenseService($wrappedService);

        self::assertTrue($service->getStatus(false)->hasNoLicense());
    }
}
