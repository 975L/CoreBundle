<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Controller\Management\AiSearchAnswerCrudController;
use c975L\UiBundle\Entity\AiSearchAnswer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

// The sources of an answer are a list: shown as a plain field, a text field refusing any row holding one
class AiSearchAnswerCrudControllerTest extends TestCase
{
    public function testTheSourcesAreShownAsTheirTitles(): void
    {
        $controller = new AiSearchAnswerCrudController($this->createStub(ConfigServiceInterface::class), $this->createStub(TranslatorInterface::class));
        $sources = array_values(array_filter(iterator_to_array($controller->configureFields(Crud::PAGE_INDEX)), static fn (FieldInterface $field): bool => 'sources' === $field->getAsDto()->getProperty()))[0];
        $answer = new \ReflectionClass(AiSearchAnswer::class)->newInstanceWithoutConstructor();
        $answer->recordAnswer('Text', [['url' => '/item-1', 'title' => 'Item 1'], ['url' => '/item-2', 'title' => 'Item 2']], true, 'v1');

        $this->assertSame(Field::class, $sources::class);
        $this->assertSame('Item 1, Item 2', ($sources->getAsDto()->getFormatValueCallable())(null, $answer));
    }
}
