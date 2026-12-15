<?php

declare(strict_types=1);

/*
 * This file is part of the Doctrine Behavioral Extensions package.
 * (c) Gediminas Morkevicius <gediminas.morkevicius@gmail.com> http://www.gediminasm.org
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gedmo\Tests\Translatable;

use Doctrine\Common\EventManager;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Query;
use Gedmo\Tests\Tool\BaseTestCaseORM;
use Gedmo\Tests\Translatable\Fixture\Article;
use Gedmo\Translatable\Entity\Translation;
use Gedmo\Translatable\Query\TreeWalker\TranslationWalker;
use Gedmo\Translatable\TranslatableListener;

final class TranslationWalkerForeignKeyCastTest extends BaseTestCaseORM
{
    public function testCastsIntegerIdentifierOnMySQL(): void
    {
        $sql = $this->translatedArticleSql(true);

        static::assertMatchesRegularExpression('/\.foreign_key = CAST\(\w+\.id AS CHAR CHARACTER SET ascii\)/', $sql);
        static::assertDoesNotMatchRegularExpression('/\.foreign_key = \w+\.id\b/', $sql);
    }

    public function testDoesNotCastOnOtherPlatforms(): void
    {
        $sql = $this->translatedArticleSql(false);

        static::assertStringNotContainsString('.foreign_key = CAST(', $sql);
        static::assertMatchesRegularExpression('/\.foreign_key = \w+\.id\b/', $sql);
    }

    protected function getUsedEntityFixtures(): array
    {
        return [
            Article::class,
            Translation::class,
        ];
    }

    private function translatedArticleSql(bool $mySQLPlatform): string
    {
        $listener = new TranslatableListener();
        $listener->setDefaultLocale('en_us');
        $listener->setTranslatableLocale('de_de');
        $evm = new EventManager();
        $evm->addEventSubscriber($listener);

        $config = $this->getDefaultConfiguration();
        if ($mySQLPlatform) {
            $config->setMiddlewares([new class implements Middleware {
                public function wrap(Driver $driver): Driver
                {
                    return new class($driver) extends AbstractDriverMiddleware {
                        /**
                         * @param mixed $versionProvider
                         */
                        public function getDatabasePlatform($versionProvider = null): AbstractPlatform
                        {
                            return new MySQL80Platform();
                        }

                        /**
                         * Used by DBAL 3 to detect the platform.
                         *
                         * @param string $version
                         */
                        public function createDatabasePlatformForVersion($version): AbstractPlatform
                        {
                            return new MySQL80Platform();
                        }
                    };
                }
            }]);
        }

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $em = new EntityManager($connection, $config, $evm);

        $query = $em->createQuery('SELECT a FROM '.Article::class.' a');
        $query->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, TranslationWalker::class);

        $sql = $query->getSQL();
        static::assertIsString($sql);

        return $sql;
    }
}
