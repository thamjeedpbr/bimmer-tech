<?php

namespace App\Service;

use App\Repository\SoftwareVersionRepository;
use App\Traits\HwVersionPatternTrait;

/**
 * Core business logic for firmware version checking.
 *
 * Replicates the exact matching behaviour from the original ConnectedSiteController::softwareDownload().
 * All response arrays produced here map directly to the JSON responses expected by the frontend.
 *
 * Reusable by the API controller, CLI commands, or any future endpoint that needs the same logic.
 */
class SoftwareVersionChecker
{
    use HwVersionPatternTrait;

    public function __construct(
        private readonly SoftwareVersionRepository $repository,
    ) {
    }

    /**
     * Checks the given software/hardware version combination and returns a JSON-ready array.
     *
     * Possible response shapes (HTTP 200 in all cases — identical to original):
     *   - Invalid HW pattern  : ['msg' => '...']
     *   - Up to date          : ['versionExist' => true,  'msg' => 'Your system is upto date!', 'link' => '', 'st' => '', 'gd' => '']
     *   - Update available    : ['versionExist' => true,  'msg' => 'The latest version...',     'link' => '...', 'st' => '...', 'gd' => '...']
     *   - Version not found   : ['versionExist' => false, 'msg' => '...', 'link' => '', 'st' => '', 'gd' => '']
     *
     * @return array<string, mixed>
     */
    public function check(string $version, string $hwVersion): array
    {
        $hw = $this->classifyHwVersion($hwVersion);

        if (!$hw['valid']) {
            return ['msg' => 'There was a problem identifying your software. Contact us for help.'];
        }

        // Strip leading v/V (e.g. "v3.3.7" → "3.3.7")
        if (str_starts_with($version, 'v') || str_starts_with($version, 'V')) {
            $version = substr($version, 1);
        }

        $candidates = $this->repository->findByVersionAltCaseInsensitive($version);

        foreach ($candidates as $row) {
            $isLciEntry = str_starts_with($row->getName(), 'LCI');

            // Standard HW must only match standard entries; LCI HW must only match LCI entries
            if ($hw['isLCI'] !== $isLciEntry) {
                continue;
            }

            // For LCI hardware, the entry name must contain the specific LCI type (CIC / NBT / EVO)
            if ($hw['isLCI'] && !str_contains(strtolower($row->getName()), strtolower($hw['lciHwType']))) {
                continue;
            }

            if ($row->isLatest()) {
                return [
                    'versionExist' => true,
                    'msg'          => 'Your system is upto date!',
                    'link'         => '',
                    'st'           => '',
                    'gd'           => '',
                ];
            }

            $latestMsg = $hw['isLCI'] ? 'v3.4.4' : 'v3.3.7';

            return [
                'versionExist' => true,
                'msg'          => 'The latest version of software is ' . $latestMsg . ' ',
                'link'         => $row->getLink() ?? '',
                'st'           => $hw['stBool'] ? ($row->getSt() ?? '') : '',
                'gd'           => $hw['gdBool'] ? ($row->getGd() ?? '') : '',
            ];
        }

        return [
            'versionExist' => false,
            'msg'          => 'There was a problem identifying your software. Contact us for help.',
            'link'         => '',
            'st'           => '',
            'gd'           => '',
        ];
    }
}
