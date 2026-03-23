<?php

namespace App\Traits;

/**
 * Provides HW version pattern matching logic for BimmerTech CarPlay/Android Auto firmware.
 *
 * Five patterns identify two hardware families:
 *   - Standard (non-LCI): CPAA_* (ST), CPAA_G_* (GD)
 *   - LCI: B_C_* (CIC/ST), B_N_G_* (NBT/GD), B_E_G_* (EVO/GD)
 *
 * Reusable by any service or command that needs to classify HW version strings.
 */
trait HwVersionPatternTrait
{
    /**
     * Classifies a hardware version string against all known patterns.
     *
     * @return array{valid: bool, stBool: bool, gdBool: bool, isLCI: bool, lciHwType: string}
     */
    private function classifyHwVersion(string $hwVersion): array
    {
        $patternST     = '/^CPAA_[0-9]{4}\.[0-9]{2}\.[0-9]{2}(_[A-Z]+)?$/i';
        $patternGD     = '/^CPAA_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}(_[A-Z]+)?$/i';
        $patternLciCic = '/^B_C_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';
        $patternLciNbt = '/^B_N_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';
        $patternLciEvo = '/^B_E_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';

        $valid     = false;
        $stBool    = false;
        $gdBool    = false;
        $isLCI     = false;
        $lciHwType = '';

        if (preg_match($patternST, $hwVersion)) {
            $valid  = true;
            $stBool = true;
        }

        if (preg_match($patternGD, $hwVersion)) {
            $valid  = true;
            $gdBool = true;
        }

        if (preg_match($patternLciCic, $hwVersion)) {
            $valid     = true;
            $isLCI     = true;
            $lciHwType = 'CIC';
            $stBool    = true;
        } elseif (preg_match($patternLciNbt, $hwVersion)) {
            $valid     = true;
            $isLCI     = true;
            $lciHwType = 'NBT';
            $gdBool    = true;
        } elseif (preg_match($patternLciEvo, $hwVersion)) {
            $valid     = true;
            $isLCI     = true;
            $lciHwType = 'EVO';
            $gdBool    = true;
        }

        return [
            'valid'     => $valid,
            'stBool'    => $stBool,
            'gdBool'    => $gdBool,
            'isLCI'     => $isLCI,
            'lciHwType' => $lciHwType,
        ];
    }
}
