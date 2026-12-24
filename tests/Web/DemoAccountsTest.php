<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Application\UseCase\Account\VerifySecondFactor\VerifySecondFactorRequest;
use App\Application\UseCase\Account\VerifySecondFactor\VerifySecondFactorUseCase;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoLogins;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoSecondFactor;
use App\Infrastructure\Presentation\Web\Component\DemoAccounts;
use App\Infrastructure\Presentation\Web\Component\DemoSecondFactorCode;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\Routing\RouterInterface;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

/**
 * The accounts of the demo data on the sign-in page: useful in development, absent anywhere else.
 */
final class DemoAccountsTest extends WebTestCase
{
    use DatabaseResetTrait;
    use InteractsWithTwigComponents;

    public function testTheSignInPagesGiveNothingOutsideDevelopment(): void
    {
        $client = static::createClient();
        $id = self::accounts()->create(DemoDirectory::ADMIN, 'Ada Admin', platformAdmin: true, secondFactor: false);
        self::enrol($id);

        $client->request('GET', '/fr/connexion');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.demo-accounts');
        $page = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString(DemoDirectory::PASSWORD, $page);
        self::assertStringNotContainsString(DemoDirectory::ADMIN, $page);
        self::assertStringNotContainsString(DemoSecondFactor::SECRET, $page);

        $client->followRedirects();
        $client->submitForm('Se connecter', ['_username' => DemoDirectory::ADMIN, '_password' => AccountFactory::PASSWORD]);
        self::assertRouteSame('second_factor_challenge');
        self::assertSelectorNotExists('.demo-accounts');
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('developmentClasses')]
    public function testNothingIsRegisteredInProduction(string $class): void
    {
        $environments = array_map(static fn (\ReflectionAttribute $attribute): string => $attribute->newInstance()->env, new \ReflectionClass($class)->getAttributes(When::class));

        self::assertSame(['dev', 'test'], $environments);
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function developmentClasses(): iterable
    {
        yield 'the reader of the accounts' => [DemoLogins::class];
        yield 'the panel of the sign-in page' => [DemoAccounts::class];
        yield 'the code of the second step' => [DemoSecondFactorCode::class];
    }

    public function testEveryDemoAccountIsListedWithAButtonToSignIn(): void
    {
        self::bootKernel();
        self::accounts()->create(DemoDirectory::ADMIN, 'Ada Admin', platformAdmin: true);
        self::accounts()->create('zoe.lambert@adess.demo', 'Zoé Lambert', 'pending');
        self::accounts()->create('laura.masson@adess.demo', 'Laura Masson');
        self::accounts()->create('quelquun@exemple.org', 'Personne Réelle');
        self::getContainer()->get(RouterInterface::class)->getContext()->setParameter('_locale', 'fr');

        $panel = $this->renderTwigComponent('DemoAccounts')->crawler();

        self::assertNull($panel->filter('details.demo-accounts')->attr('open'), 'The panel is folded.');
        self::assertSame([DemoDirectory::ADMIN, 'laura.masson@adess.demo', 'zoe.lambert@adess.demo'], $panel->filter('button[name="_username"]')->extract(['value']), 'The accounts of the demo only.');
        self::assertSame(['Parcours guidé 1', 'Sans structure 1', 'Connexion refusée (en attente, refusé, suspendu) 1'], $panel->filter('details details > summary')->each(static fn ($group): string => $group->text()));
        self::assertSame(DemoDirectory::PASSWORD, $panel->filter('input[name="_password"]')->attr('value'));
        self::assertStringContainsString(DemoSecondFactor::SECRET, $panel->text());
    }

    public function testThePanelTellsHowToCreateTheAccounts(): void
    {
        self::bootKernel();

        self::assertStringContainsString('make fixtures', $this->renderTwigComponent('DemoAccounts')->crawler()->text());
    }

    public function testTheCodeGivenIsAcceptedEvenTwiceInARow(): void
    {
        self::bootKernel();
        $id = self::accounts()->create(DemoDirectory::ADMIN, 'Ada Admin', platformAdmin: true, secondFactor: false);
        self::enrol($id);
        $logins = self::getContainer()->get(DemoLogins::class);
        $verify = self::getContainer()->get(VerifySecondFactorUseCase::class);

        foreach (['first', 'second'] as $time) {
            $code = $logins->secondFactorCode($id);
            self::assertNotNull($code, "The {$time} sign-in.");
            self::assertSame($id, $verify->execute(new VerifySecondFactorRequest($id, $code))->readModel->id);
        }
    }

    public function testNoCodeIsGivenForAnotherKey(): void
    {
        self::bootKernel();
        $id = self::accounts()->create('camille.roche@adess.demo', 'Camille Roche', secondFactor: true);

        self::assertNull(self::getContainer()->get(DemoLogins::class)->secondFactorCode($id));
    }

    private static function enrol(string $id): void
    {
        new DemoSecondFactor(self::getContainer()->get(AccountRepositoryInterface::class))->enrol($id);
    }

    private static function accounts(): AccountFactory
    {
        $factory = self::getContainer()->get(AccountFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof AccountFactory);

        return $factory;
    }
}
