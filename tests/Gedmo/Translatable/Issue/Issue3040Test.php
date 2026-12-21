<?php

declare(strict_types=1);

/*
 * This file is part of the Doctrine Behavioral Extensions package.
 * (c) Gediminas Morkevicius <gediminas.morkevicius@gmail.com> http://www.gediminasm.org
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gedmo\Tests\Translatable\Issue;

use Doctrine\Common\EventManager;
use Gedmo\Tests\Tool\BaseTestCaseORM;
use Gedmo\Tests\Translatable\Fixture\Issue3040\Article;
use Gedmo\Translatable\Entity\Repository\TranslationRepository;
use Gedmo\Translatable\Entity\Translation;
use Gedmo\Translatable\TranslatableListener;

final class Issue3040Test extends BaseTestCaseORM
{
    private TranslatableListener $translatableListener;

    protected function setUp(): void
    {
        parent::setUp();

        $evm = new EventManager();

        $this->translatableListener = new TranslatableListener();
        $this->translatableListener->setTranslatableLocale('en');
        $this->translatableListener->setDefaultLocale('en');
        $evm->addEventSubscriber($this->translatableListener);

        $this->getDefaultMockSqliteEntityManager($evm);
    }

    public function testShouldUsePrivateLocalePropertyDeclaredInMappedSuperclass(): void
    {
        $article = new Article();
        $article->setTitle('title in en');
        $this->em->persist($article);
        $this->em->flush();

        $article->setLocale('de');
        $article->setTitle('title in de');
        $this->em->flush();
        $this->em->clear();

        $repo = $this->em->getRepository(Translation::class);
        static::assertInstanceOf(TranslationRepository::class, $repo);

        $translations = $repo->findTranslations($article);
        static::assertCount(1, $translations);
        static::assertArrayHasKey('de', $translations);
        static::assertSame('title in de', $translations['de']['title']);

        $article = $this->em->find(Article::class, $article->getId());
        static::assertInstanceOf(Article::class, $article);
        static::assertSame('title in en', $article->getTitle());
    }

    protected function getUsedEntityFixtures(): array
    {
        return [
            Translation::class,
            Article::class,
        ];
    }
}
