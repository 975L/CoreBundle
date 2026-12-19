<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Maker;

use c975L\UiBundle\Form\Block\AbstractBlockType;
use c975L\UiBundle\Maker\MakeBlockCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Only covers the deterministic, IO-free parts of the Maker - generate()/interact() delegate to MakerBundle's own Generator/ConsoleStyle (file writing, prompting) which need a real booted app to exercise meaningfully, so they're verified manually via "bin/console c975l:ui:block:create"
class MakeBlockCommandTest extends TestCase
{
    public function testCommandNameMatchesCustomC975lConvention(): void
    {
        $this->assertSame('c975l:ui:block:create', MakeBlockCommand::getCommandName());
    }

    public function testCommandDescriptionIsNotEmpty(): void
    {
        $this->assertNotSame('', MakeBlockCommand::getCommandDescription());
    }

    // REQUIRED, not OPTIONAL: interact() fills it in before Console's own argument validation runs for an interactive session, but --no-interaction skips interact() - REQUIRED lets Console itself reject a missing argument with a clear message instead of generate() crashing on a null value
    public function testConfigureCommandAddsRequiredKindArgument(): void
    {
        $command = new Command('c975l:ui:block:create');
        new MakeBlockCommand()->configureCommand($command, new InputConfiguration());

        $this->assertTrue($command->getDefinition()->hasArgument('kind'));
        $this->assertTrue($command->getDefinition()->getArgument('kind')->isRequired());
    }

    // The generated form type is run, not read: it has to load and to carry the options every block form shares
    public function testGeneratedFormTypeExtendsTheSharedBase(): void
    {
        $namespace = 'App\Form\Block';
        $class_name = 'MakerSampleType';
        ob_start();
        require \dirname(__DIR__, 2) . '/src/Resources/skeleton/block/Type.tpl.php';
        $file = tempnam(sys_get_temp_dir(), 'block');
        file_put_contents($file, ob_get_clean());
        require $file;
        unlink($file);

        $type = new ('App\Form\Block\MakerSampleType')();
        $resolver = new OptionsResolver();
        $type->configureOptions($resolver);

        $this->assertInstanceOf(AbstractBlockType::class, $type);
        $this->assertSame(['data_class' => null, 'translation_domain' => 'messages'], $resolver->resolve());
    }
}
