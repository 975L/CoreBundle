<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form;

use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Form\ReportStateType;
use c975L\UiBundle\Repository\ReportSettingRepository;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportService;
use c975L\UiBundle\Service\ReportStateQueue;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ReportStateTypeTest extends TypeTestCase
{
    private ?ReportSetting $setting = null;

    private ReportStateQueue $queue;

    /** @var list<array{string, string, ?bool, bool}> */
    private array $written = [];

    protected function setUp(): void
    {
        // TypeTestCase would otherwise create a bare mock for this, which PHPUnit 13 flags as a notice
        $this->dispatcher = $this->createStub(EventDispatcherInterface::class);

        parent::setUp();
    }

    protected function getExtensions(): array
    {
        $repository = $this->createStub(ReportSettingRepository::class);
        $repository->method('findOneByOwner')->willReturnCallback(fn (): ?ReportSetting => $this->setting);
        $policy = $this->createStub(ReportPolicy::class);
        $policy->method('isSiteEnabled')->willReturn(true);
        $policy->method('isTypeEnabled')->willReturn(true);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $reportService = $this->createStub(ReportService::class);
        $reportService->method('setState')->willReturnCallback(function (mixed ...$arguments): void {
            $this->written[] = $arguments;
        });

        return [new PreloadedExtension([new ReportStateType($repository, $policy, $this->queue = new ReportStateQueue($reportService), $translator)], [])];
    }

    // A form over a thing keyed "12", the field standing for its report state
    private function form(object $entity): FormInterface
    {
        return $this->factory->createBuilder(FormType::class, $entity)
            ->add('reportState', ReportStateType::class, ['mapped' => false, 'report_type' => 'catalog', 'key_property' => 'id'])
            ->getForm()
        ;
    }

    private function entity(?int $id): object
    {
        return new readonly class ($id) {
            public function __construct(private ?int $id)
            {
            }

            public function getId(): ?int
            {
                return $this->id;
            }
        };
    }

    // The choices are shown as written, the label left to the form's translation so a translatable one (ReportStateField's) renders
    public function testOnlyTheChoicesAreLeftUntranslated(): void
    {
        $view = $this->form($this->entity(12))->get('reportState')->createView();

        $this->assertFalse($view->vars['choice_translation_domain']);
        $this->assertNotFalse($view->vars['translation_domain']);
    }

    // The thing's own row is shown, none reading as "as the general setting"
    public function testTheStoredStateIsShown(): void
    {
        $this->assertSame(ReportStateType::INHERIT, $this->form($this->entity(12))->get('reportState')->getData());

        $this->setting = new ReportSetting()->setEnabled(false);
        $this->assertSame(ReportStateType::OFF, $this->form($this->entity(12))->get('reportState')->getData());
    }

    // The choice is written once its own thing is stored, once, even while it is not shown yet
    public function testTheChoiceIsWrittenOnceStored(): void
    {
        $entity = $this->entity(12);
        $form = $this->form($entity);

        $form->submit(['reportState' => ReportStateType::ON]);
        $this->assertTrue($form->isValid());
        $this->queue->flush($this->entity(12));
        $this->queue->flush($entity);
        $this->queue->flush($entity);

        $this->assertSame([['catalog', '12', true, false]], $this->written);
    }
}
