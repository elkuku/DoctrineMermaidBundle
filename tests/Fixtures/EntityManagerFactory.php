<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;

final class EntityManagerFactory
{
    public static function create(): EntityManager
    {
        // Built by hand: the ORMSetup helpers changed their names during ORM 3.x.
        $config = new Configuration();
        $config->setMetadataDriverImpl(new AttributeDriver([__DIR__.'/Entity']));
        if (\PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        } else {
            $config->setProxyDir(\sys_get_temp_dir().'/kuku_doctrine_mermaid_proxies');
            $config->setProxyNamespace('KuKuDoctrineMermaidProxies');
        }

        return new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);
    }
}
