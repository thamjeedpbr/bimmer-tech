<?php

namespace App\Controller\Admin;

use App\Repository\SoftwareVersionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class ExportController extends AbstractController
{
    public function __construct(
        private readonly SoftwareVersionRepository $repository,
    ) {
    }

    /**
     * Exports all software versions as softwareversions.json (same format as the original file).
     * Accessible from the admin panel. Requires ROLE_ADMIN.
     */
    #[Route('/admin/export/softwareversions', name: 'admin_export_json', methods: ['GET'])]
    public function exportJson(): JsonResponse
    {
        $versions = $this->repository->findBy([], ['name' => 'ASC', 'systemVersion' => 'ASC']);

        $data = array_map(static function ($v) {
            return [
                'name'               => $v->getName(),
                'system_version'     => $v->getSystemVersion(),
                'system_version_alt' => $v->getSystemVersionAlt(),
                'link'               => $v->getLink() ?? '',
                'st'                 => $v->getSt() ?? '',
                'gd'                 => $v->getGd() ?? '',
                'latest'             => $v->isLatest(),
            ];
        }, $versions);

        $response = new JsonResponse($data, 200, [], false);
        $response->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Trigger file download
        $response->headers->set(
            'Content-Disposition',
            $response->headers->makeDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                'softwareversions.json'
            )
        );

        return $response;
    }
}
