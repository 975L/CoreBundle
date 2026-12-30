<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;

// All site_config rows, single source for Sync exports and the sync all shortcut
class ConfigExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Security $security,
    ) {
    }

    public function getKind(): string
    {
        return ConfigImportProvider::KIND;
    }

    public function exportAll(): array
    {
        $items = array_map(static fn (array $row): array => [
            'slug' => $row['slug'],
            'label' => $row['label'],
            'isSensitive' => (bool) $row['is_sensitive'],
            'isRestricted' => (bool) $row['is_restricted'],
            'value' => $row['value'],
            'kind' => $row['kind'],
            // Stored as a json string, exported as the list itself so the payload stays readable and re-importable as-is
            'choices' => null !== $row['choices'] ? json_decode((string) $row['choices'], true) : null,
            'group' => $row['group'],
            'description' => $row['description'],
            'severity' => $row['severity'],
        ], $this->fetchRows());

        return ['items' => $items, 'files' => []];
    }

    // Raw rows without restricted ones below ROLE_SUPER_ADMIN, null is_restricted not counted as restricted
    public function fetchRows(): array
    {
        $sql = 'SELECT `label`, `slug`, `is_sensitive`, `is_restricted`, `value`, `kind`, `choices`, `group`, `description`, `severity`, `creation`, `modification` FROM `site_config`';
        if (!$this->security->isGranted('ROLE_SUPER_ADMIN')) {
            $sql .= ' WHERE `is_restricted` IS NULL OR `is_restricted` = 0';
        }
        $sql .= ' ORDER BY `slug`';

        return $this->connection->fetchAllAssociative($sql);
    }
}
