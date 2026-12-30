<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Util;

use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormInterface;

// Reconciles a Doctrine collection with submitted arrays by ID, as by_reference:false diffing misses removals when nested
final class CollectionReconciler
{
    public function __construct()
    {
    }

    // Unmapped entry "id" for sortable collections, "data" set in add() during PRE_SET_DATA since setData() gets overwritten
    public static function addIdField(FormInterface $form, ?int $id): void
    {
        $form->add('id', HiddenType::class, [
            'mapped' => false,
            'required' => false,
            'data' => $id,
        ]);
    }

    public static function pruneRemoved(iterable $existing, array $submittedEntries, callable $remove): void
    {
        $submittedIds = self::extractIds($submittedEntries);

        foreach ($existing as $item) {
            if (!in_array((string) $item->getId(), $submittedIds, true)) {
                $remove($item);
            }
        }
    }

    // Restores protected entries a submission left out, as only the server can refuse a removal
    public static function restoreKept(FormInterface $collection, array $submittedEntries, callable $keep): array
    {
        $submittedIds = self::extractIds($submittedEntries);

        foreach ($collection as $name => $child) {
            $item = $child->getData();
            if (!\is_object($item) || null === $item->getId() || !$keep($item)) {
                continue;
            }

            if (!in_array((string) $item->getId(), $submittedIds, true)) {
                $submittedEntries[$name] = self::viewData($child);
            }
        }

        return $submittedEntries;
    }

    // What the browser would have sent for a form, rebuilt from its current view data so that nothing it leaves out is cleared
    private static function viewData(FormInterface $form): mixed
    {
        if (!$form->getConfig()->getCompound()) {
            return $form->getViewData();
        }

        $data = [];
        foreach ($form as $name => $child) {
            $data[$name] = self::viewData($child);
        }

        return $data;
    }

    // Drops entries neither matching an ID nor really new, else CollectionType binds them to null; call after pruneRemoved()
    public static function dropOrphaned(array $submittedEntries, iterable $survivors, callable $isNewEntry): array
    {
        $survivingIds = [];
        foreach ($survivors as $item) {
            $survivingIds[] = (string) $item->getId();
        }

        return array_filter($submittedEntries, static function (mixed $entry) use ($survivingIds, $isNewEntry): bool {
            if (!is_array($entry)) {
                return false;
            }

            $id = $entry['id'] ?? null;
            if (null !== $id && '' !== $id) {
                return in_array((string) $id, $survivingIds, true);
            }

            return $isNewEntry($entry);
        });
    }

    // Pulls the "id" of each submitted entry, dropping entries that aren't arrays and IDs that are null/empty
    private static function extractIds(array $submittedEntries): array
    {
        return array_filter(
            array_map(
                static fn (mixed $entry): ?string => is_array($entry) ? ($entry['id'] ?? null) : null,
                $submittedEntries
            ),
            static fn (?string $id): bool => null !== $id && '' !== $id
        );
    }
}
