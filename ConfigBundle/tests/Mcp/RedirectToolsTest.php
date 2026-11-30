<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\RedirectTools;
use c975L\ConfigBundle\Repository\RedirectRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RedirectToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The four tools, only the delete destroying
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['config_redirect_list', 'config_redirect_create', 'config_redirect_edit', 'config_redirect_delete'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, true, true, false], array_map(static fn ($tool): bool => $tool->writes, $tools));
        $this->assertSame([false, false, false, true], array_map(static fn ($tool): bool => $tool->destroys, $tools));
    }

    // The rows the repository finds, the limit kept within its bounds
    public function testList(): void
    {
        $repository = $this->createMock(RedirectRepository::class);
        $repository->expects($this->once())->method('findForAgents')->with('item', true, RedirectTools::MAX_LIMIT)->willReturn([$this->redirect(1)]);

        $this->assertSame([['id' => 1, 'fromPath' => '/item-1', 'toUrl' => '/item-2', 'permanent' => true, 'gone' => false]], $this->tools($repository)->list('item', true, 500));
    }

    // A full url gives its path, the row persisted and flushed once
    public function testCreate(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($this->isInstanceOf(Redirect::class));
        $entityManager->expects($this->once())->method('flush');

        $created = $this->tools(entityManager: $entityManager)->create(' https://example.com/catalog/item-1?utm=x ', ' /catalog/item-2 ', false);

        $this->assertSame(['/catalog/item-1', '/catalog/item-2', false, false], [$created['fromPath'], $created['toUrl'], $created['permanent'], $created['gone']]);
    }

    // A row the constraints refuse (a path already redirected, a destination missing) is neither persisted nor flushed
    public function testCreateRefusedByTheConstraints(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame('item: taken', $this->refusal(fn () => $this->tools(entityManager: $entityManager, guard: $this->guard(violation: 'taken'))->create('/item-1')));
    }

    // An empty old path is refused rather than read as the home page
    public function testCreateRefusesAnEmptyPath(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');

        $this->assertSame('The old path is empty.', $this->refusal(fn () => $this->tools(entityManager: $entityManager)->create(' ', '/item-1')));
    }

    // Only what is given is changed, an empty destination clearing it
    public function testEdit(): void
    {
        $redirect = $this->redirect(1);

        $edited = $this->tools($this->holding($redirect))->edit(1, toUrl: '', gone: true);

        $this->assertSame(['id' => 1, 'fromPath' => '/item-1', 'toUrl' => null, 'permanent' => true, 'gone' => true], $edited);
    }

    // An edit the constraints refuse is not flushed
    public function testEditRefusedByTheConstraints(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame('item: blank', $this->refusal(fn () => $this->tools($this->holding($this->redirect(1)), $entityManager, $this->guard(violation: 'blank'))->edit(1, toUrl: '')));
    }

    // An administrator deletes a row
    public function testDelete(): void
    {
        $redirect = $this->redirect(1);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($redirect);
        $entityManager->expects($this->once())->method('flush');

        $this->assertSame(['id' => 1, 'fromPath' => '/item-1', 'deleted' => true], $this->tools($this->holding($redirect), $entityManager)->delete(1));
    }

    // An editor may not delete, as on the back office
    public function testDeleteRefusedToAnEditor(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('remove');

        $this->assertSame('This account may not delete a redirect.', $this->refusal(fn () => $this->tools($this->holding($this->redirect(1)), $entityManager, $this->guard(['site-role-editor']))->delete(1)));
    }

    // An unknown id is refused by the tools reading one row
    #[DataProvider('oneRowTools')]
    public function testUnknownRedirect(string $tool): void
    {
        $this->assertSame('No redirect 9.', $this->call($this->tools(), $tool));
    }

    // An account without the editor role is refused, before any row is looked up
    #[DataProvider('editorTools')]
    public function testRefusedWithoutTheRole(string $tool): void
    {
        $repository = $this->createMock(RedirectRepository::class);
        $repository->expects($this->never())->method('find');
        $repository->expects($this->never())->method('findForAgents');

        $this->assertSame('This account may not work on the redirects.', $this->call($this->tools($repository, guard: $this->guard([])), $tool));
    }

    /** @return iterable<array{string}> */
    public static function oneRowTools(): iterable
    {
        yield ['edit'];
        yield ['delete'];
    }

    /** @return iterable<array{string}> */
    public static function editorTools(): iterable
    {
        yield ['list'];
        yield ['create'];
        yield ['edit'];
    }

    // The refusal of one tool called on the row 9
    private function call(RedirectTools $tools, string $tool): string
    {
        return $this->refusal(static fn () => match ($tool) {
            'list' => $tools->list(),
            'create' => $tools->create('/item-9', '/item-1'),
            'edit' => $tools->edit(9, toUrl: '/item-1'),
            default => $tools->delete(9),
        });
    }

    // A repository finding the row given by its id
    private function holding(Redirect $redirect): RedirectRepository
    {
        $repository = $this->createStub(RedirectRepository::class);
        $repository->method('find')->willReturn($redirect);

        return $repository;
    }

    // A row with its id set as Doctrine would
    private function redirect(int $id): Redirect
    {
        $redirect = new Redirect()->setFromPath('item-' . $id)->setToUrl('/item-' . ($id + 1));
        new \ReflectionProperty(Redirect::class, 'id')->setValue($redirect, $id);

        return $redirect;
    }

    // The tools over the services given, an editor and administrator account by default
    private function tools(?RedirectRepository $repository = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): RedirectTools
    {
        return new RedirectTools(
            $repository ?? $this->createStub(RedirectRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(),
        );
    }
}
