<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Repository;

use c975L\UiBundle\Entity\ReportSetting;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReportSetting>
 */
class ReportSettingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReportSetting::class);
    }

    // Every setting of one kind of thing, keyed by the thing's key, the whole kind under an empty one
    /** @return array<string, bool> */
    public function findStatesForType(string $ownerType): array
    {
        $states = [];
        foreach ($this->findBy(['ownerType' => $ownerType]) as $setting) {
            $states[$setting->getOwnerKey()] = $setting->isEnabled();
        }

        return $states;
    }

    public function findOneByOwner(string $ownerType, string $ownerKey): ?ReportSetting
    {
        return $this->findOneBy(['ownerType' => $ownerType, 'ownerKey' => $ownerKey]);
    }

    // Every row, kinds first then the things of each kind, as the settings screen and the agents read them
    /** @return list<ReportSetting> */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['ownerType' => 'ASC', 'ownerKey' => 'ASC']);
    }
}
