<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use c975L\ConfigBundle\Management\GuidedProjectBuilder;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class GuidedProjectController extends AbstractController
{
    public function __construct(
        private readonly GuidedProjectBuilder $guidedProjectBuilder,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Lists available guided projects by bundle on a page of its own, /management/guided-projects
    #[AdminRoute(path: '/guided-projects', name: 'guided_projects_index')]
    public function index(): Response
    {
        // Same floor as the dashboard, the builder dropping every project whose role the user lacks
        $this->denyAccessUnlessGranted(BackOfficeAccessVoter::ACCESS);

        return $this->render(
            '@c975LConfig/management/guided_projects.html.twig',
            [
                'groups' => $this->guidedProjectBuilder->getProjectsByBundle(),
                'siteName' => $this->configService->get('site-name'),
            ]
        );
    }

    // Serves project steps to the panel, requested only during a parcours, under the Dashboard to avoid /{entityId}
    #[AdminRoute(path: '/guided-project/{slug}', name: 'guided_project_steps', options: ['methods' => ['GET']])]
    public function steps(string $slug): JsonResponse
    {
        // Same floor as the dashboard the panel is started from - GuidedProjectBuilder::getProject() still answers null for a project the caller lacks the role of
        $this->denyAccessUnlessGranted(BackOfficeAccessVoter::ACCESS);

        // Null both for a slug no provider declares anymore and for a project the current user lacks the role for - the panel treats the 404 the same either way, dropping the slug and forgetting it
        $project = $this->guidedProjectBuilder->getProject($slug);
        if (null === $project) {
            throw $this->createNotFoundException();
        }

        return new JsonResponse($project);
    }
}
