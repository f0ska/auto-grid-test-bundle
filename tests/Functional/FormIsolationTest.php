<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Tests\Functional;

use F0ska\AutoGridTestBundle\Form\ShipOrderType;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * The bundle does not change forms outside its grids.
 */
class FormIsolationTest extends KernelTestCase
{
    public function testBundleRegistersNoGlobalFormExtension(): void
    {
        $application = new Application(self::bootKernel());
        $command = new CommandTester($application->find('debug:form'));
        $command->execute(['--format' => 'json']);
        $registered = json_decode($command->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        foreach (['type_extensions', 'type_guessers'] as $kind) {
            $this->assertNotEmpty($registered[$kind]);
            foreach ($registered[$kind] as $class) {
                $this->assertStringStartsNotWith('F0ska\\', $class);
            }
        }

        foreach (self::getContainer()->getParameter('twig.form.resources') as $theme) {
            $this->assertStringNotContainsStringIgnoringCase('AutoGrid', $theme);
        }
    }

    public function testFormOutsideGridKeepsConfiguredCsrfTokenId(): void
    {
        $form = self::getContainer()->get(FormFactoryInterface::class)->createNamed('outside', ShipOrderType::class);

        // This value comes from the stateless token `submit` of the configuration.
        $this->assertSame('csrf-token', $form->createView()['_token']->vars['value']);
    }
}
