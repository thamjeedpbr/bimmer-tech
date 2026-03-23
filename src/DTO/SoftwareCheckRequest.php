<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Input DTO for the firmware version check API.
 * Decoupled from HTTP so it can be instantiated and validated in tests directly.
 */
class SoftwareCheckRequest
{
    #[Assert\NotBlank(message: 'Version is required')]
    public string $version = '';

    #[Assert\NotBlank(message: 'HW Version is required')]
    public string $hwVersion = '';

    /** MCU version is accepted but not used in matching logic. */
    public string $mcuVersion = '';
}
