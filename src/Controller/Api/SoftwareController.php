<?php

namespace App\Controller\Api;

use App\DTO\SoftwareCheckRequest;
use App\Service\SoftwareVersionChecker;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * API endpoint for firmware version checking.
 *
 * Route matches the original: POST /api2/carplay/software/version
 * All responses use HTTP 200 with JSON — identical to the original behaviour.
 *
 * Controller is intentionally thin: validate → delegate to service → return response.
 */
class SoftwareController extends AbstractController
{
    public function __construct(
        private readonly SoftwareVersionChecker $checker,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/api2/carplay/software/version', name: 'api_software_version_check', methods: ['POST'])]
    public function checkVersion(Request $request): JsonResponse
    {
        $dto             = new SoftwareCheckRequest();
        $dto->version    = (string) $request->request->get('version', '');
        $dto->mcuVersion = (string) $request->request->get('mcuVersion', '');
        $dto->hwVersion  = (string) $request->request->get('hwVersion', '');

        $violations = $this->validator->validate($dto);

        // Return first validation error as {msg: "..."} with HTTP 200 — identical to original
        if (count($violations) > 0) {
            return new JsonResponse(['msg' => $violations[0]->getMessage()]);
        }

        $result = $this->checker->check($dto->version, $dto->hwVersion);

        return new JsonResponse($result);
    }
}
