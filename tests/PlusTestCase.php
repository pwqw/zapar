<?php

namespace Tests;

use App\Facades\License;
use App\Services\License\Contracts\LicenseServiceInterface;
use Tests\Fakes\FakePlusLicenseService;
use Tests\TestCase as BaseTestCase;

class PlusTestCase extends BaseTestCase
{
    public static function enablePlusLicense(): void
    {
        $fakePlusLicenseService = app(FakePlusLicenseService::class);

        License::swap($fakePlusLicenseService);
        app()->instance(LicenseServiceInterface::class, $fakePlusLicenseService);
    }

    public function setUp(): void
    {
        parent::setUp();

        self::enablePlusLicense();
    }
}
