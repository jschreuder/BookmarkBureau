<?php declare(strict_types=1);

namespace jschreuder\BookmarkBureau\Controller;

use InvalidArgumentException;
use jschreuder\BookmarkBureau\OutputSpec\FullDashboardOutputSpec;
use jschreuder\BookmarkBureau\Response\ResponseTransformerInterface;
use jschreuder\BookmarkBureau\Service\DashboardServiceInterface;
use jschreuder\Middle\Controller\ControllerInterface;
use jschreuder\Middle\Controller\RequestFilterInterface;
use jschreuder\Middle\Controller\RequestValidatorInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Ramsey\Uuid\Uuid;
use Respect\Validation\ValidatorBuilder as v;

/**
 * Controller for retrieving a complete dashboard with all its related data
 *
 * This controller handles the complex operation of fetching a dashboard,
 * its categories with their links, and favorites, then rendering them
 * as a structured JSON response using OutputSpecs for serialization.
 */
final readonly class DashboardViewController implements
    ControllerInterface,
    RequestFilterInterface,
    RequestValidatorInterface
{
    public function __construct(
        private DashboardServiceInterface $dashboardService,
        private ResponseTransformerInterface $responseTransformer,
        private FullDashboardOutputSpec $outputSpec,
    ) {}

    #[\Override]
    public function filterRequest(
        ServerRequestInterface $request,
    ): ServerRequestInterface {
        // Extract UUID from route attributes
        $id = $request->getAttribute("dashboard_id");
        if ($id !== null) {
            return $request->withParsedBody(["dashboard_id" => $id]);
        }

        return $request->withParsedBody([]);
    }

    #[\Override]
    public function validateRequest(ServerRequestInterface $request): void
    {
        $data = (array) $request->getParsedBody();

        // Validate that ID is present and is a valid UUID
        if (!isset($data["dashboard_id"])) {
            throw new InvalidArgumentException("Dashboard ID is required");
        }

        if (!v::uuid()->isValid($data["dashboard_id"])) {
            throw new InvalidArgumentException("Invalid dashboard ID format");
        }
    }

    #[\Override]
    public function execute(ServerRequestInterface $request): ResponseInterface
    {
        /** @var array{dashboard_id: string} $data */
        $data = (array) $request->getParsedBody();
        $dashboardId = Uuid::fromString($data["dashboard_id"]);

        // Fetch the complete dashboard view (dashboard + categories with links + favorites)
        $dashboardView = $this->dashboardService->getFullDashboard(
            $dashboardId,
        );

        // Transform using the composite OutputSpec
        $dashboardArray = $this->outputSpec->transform($dashboardView);

        // Return the response
        return $this->responseTransformer->transform(
            data: [
                "success" => true,
                "data" => $dashboardArray,
            ],
            statusCode: 200,
        );
    }
}
