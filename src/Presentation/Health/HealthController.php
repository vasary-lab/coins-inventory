<?php

declare(strict_types=1);

namespace App\Presentation\Health;

use App\Shared\Infrastructure\Health\HealthChecker;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Readiness probe for the load balancer / orchestrator: 200 when every dependency works, 503 otherwise.
 * The path is fixed by the Kubernetes probes (.deployment/chart/values.yaml) and the image HEALTHCHECK.
 */
#[AsController]
final readonly class HealthController
{
    public function __construct(private HealthChecker $checker)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    #[Route(path: '/api/maintenance/health', name: 'health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $report = $this->checker->run();

        $response = new JsonResponse(
            data: [
                'status' => $report->isHealthy() ? 'ok' : 'unavailable',
                'checks' => \array_map(static fn (bool $passed): string => $passed ? 'ok' : 'failed', $report->checks),
            ],
            status: $report->isHealthy() ? JsonResponse::HTTP_OK : JsonResponse::HTTP_SERVICE_UNAVAILABLE,
        );
        $response->headers->set(key: 'Cache-Control', values: 'no-store');

        return $response;
    }
}
