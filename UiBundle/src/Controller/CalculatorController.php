<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Service\ExpressionEvaluator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

// Recomputes calculator outputs on GET without CSRF, session or limiter as sliders call it often; server-side for one formula implementation
class CalculatorController extends AbstractController
{
    public function __construct(
        private readonly FormRepository $formRepository,
        private readonly ExpressionEvaluator $expressionEvaluator,
    ) {
    }

    // Page locale set as route attribute, not "?_locale=", so number formats follow the page without changing the session choice
    #[Route(
        '/form/{name}/compute/{_locale}',
        name: 'ui_form_compute',
        requirements: ['_locale' => '%kernel.default_locale%|%c975l_config.locales_pattern%'],
        defaults: ['_locale' => null],
        methods: ['GET'],
    )]
    public function compute(string $name, Request $request): JsonResponse
    {
        $uiForm = $this->formRepository->findOneBy(['name' => $name]);
        if (null === $uiForm || !$uiForm->isCalculator() || !$uiForm->isEnabled()) {
            throw new NotFoundHttpException(sprintf('No calculator Form named "%s"', $name));
        }

        // Values are read as strings and cast by the evaluator, falling back to default then 0, never trusting the query
        $results = $this->expressionEvaluator->compute($uiForm, $request->query->all());

        // Answered as "private, no-store": the numbers belong to whoever typed them, and a shared cache holding one visitor's result would serve it to the next
        return new JsonResponse($results, headers: ['Cache-Control' => 'private, no-store']);
    }
}
