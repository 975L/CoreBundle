<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use c975L\ConfigBundle\Controller\Management\DashboardController;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Form\MediaUploadType;
use c975L\UiBundle\Registry\BlockRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BlockFormController extends AbstractController
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly FormFactoryInterface $formFactory,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Under the back office path, answered in its language and behind its access_control rule
    #[Route(DashboardController::ROUTE_PATH . '/ui/block/data-form', name: 'ui_block_data_form', methods: ['GET', 'POST'])]
    public function dataForm(Request $request): Response
    {
        // Refuses members without role whatever the site's access_control says, as other block editing screens do
        $this->denyAccessUnlessGranted($this->configService->get('site-role-editor'));

        $kind = (string) $request->query->get('k', '');
        if (!$kind || !$this->registry->has($kind)) {
            return new Response('', Response::HTTP_NO_CONTENT);
        }

        // Prefills duplicated block "data" from posted values; not "medias", as MediaUploadType's data_class rejects arrays (done client-side)
        $submittedData = null;
        if ($request->isMethod('POST') && $request->request->has('data')) {
            $data = $request->request->all('data');
            // An "id" identifies THIS block and this one only - whether auto-generated (SliderType/ImageCompareType) or an anchor typed by the editor (CardType/ReadmoreType) - so it is never carried over to the copy, which would put two elements with the same id in the page (an html validation error, and a Stimulus controller targeting the wrong section). Dropped here rather than in block-duplicate.js so it holds for every caller, and so the kind-specific type's own PRE_SET_DATA regenerates one
            unset($data['id']);
            $submittedData = ['data' => $data];
        }

        // Never persisted here, so CSRF and validation are off, as they would flag the duplicated fields before editing
        $builder = $this->formFactory
            ->createNamedBuilder('_block_', FormType::class, null, [
                'translation_domain' => 'ui',
                'csrf_protection' => false,
                'validation_groups' => false,
            ])
            // Same prefix as BlockType's "data" sub-form, so the fragment is laid out by the same block theme
            ->add('data', $this->registry->getFormClass($kind), ['label' => false, 'block_prefix' => 'ui_block_data']);

        if ($this->registry->hasMediaTypes($kind)) {
            $accept = implode(',', $this->registry->getMediaTypes($kind));

            $builder->add('medias', CollectionType::class, [
                'label' => 'label.media',
                'help' => $this->registry->getMediaHelp($kind),
                'entry_type' => MediaUploadType::class,
                'entry_options' => ['accept' => $accept, 'context' => $kind],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ]);

            // Mirrors BlockType::addMediaSubForm() - only relevant here so the AJAX-loaded preview (picking a kind on a brand new block) shows the same multi-upload input right away
            if ($this->registry->allowsMultiUpload($kind)) {
                $builder->add('mediaUpload', FileType::class, [
                    'label' => 'label.media_multi_upload',
                    'help' => 'label.media_multi_upload_help',
                    'required' => false,
                    'multiple' => true,
                    'attr' => array_filter(['accept' => $accept]),
                ]);
            }
        }

        // Mirrors BlockType::addSlotsSubForm(), so a brand new container shows its "add a slot" collection at once
        if ($this->registry->isContainer($kind)) {
            $builder->add('slots', CollectionType::class, [
                'label' => 'label.slots',
                'entry_type' => BlockType::class,
                'entry_options' => ['context' => $this->registry->getSlotContext($kind)],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ]);
        }

        $form = $builder->getForm();

        // Submits raw request strings so transformers apply (checkbox "1"), with clearMissing false to keep PRE_SET_DATA defaults
        if (null !== $submittedData) {
            $form->submit($submittedData, false);
        }

        return $this->render('@c975LUi/form/block.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
