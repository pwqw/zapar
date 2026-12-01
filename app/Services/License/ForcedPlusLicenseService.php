<?php

namespace App\Services\License;

use App\Models\License;
use App\Services\License\Contracts\LicenseServiceInterface;
use App\Values\License\LicenseStatus;

/**
 * Resolves every license check as Plus while still delegating the real license operations.
 *
 * Bound when the operator sets FORCE_PLUS_LICENSE=true, so a Plus installation can run without an
 * external license. Enabling the switch writes no data and changes no user permissions.
 */
final class ForcedPlusLicenseService implements LicenseServiceInterface
{
    public function __construct(
        private readonly LicenseServiceInterface $licenseService,
    ) {}

    public function activate(string $key): License
    {
        return $this->licenseService->activate($key);
    }

    public function deactivate(License $license): void
    {
        $this->licenseService->deactivate($license);
    }

    public function getStatus(bool $checkCache = true): LicenseStatus
    {
        // Forced mode hides license details and never validates a stale license over the network.
        // Capabilities are resolved by isPlus(), not by this status.
        return LicenseStatus::noLicense();
    }

    public function isPlus(): bool
    {
        return true;
    }

    public function isCommunity(): bool
    {
        return false;
    }

    public function isForced(): bool
    {
        return true;
    }
}
