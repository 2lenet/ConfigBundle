<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Twig;

use Lle\ConfigBundle\Service\GroupNavigation;
use Lle\ConfigBundle\Service\LabelFormatter;
use Lle\ConfigBundle\Tests\Fixtures\Config;
use Lle\ConfigBundle\Twig\GroupNavigationExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

/**
 * The label shown for a configuration: its translation, or else the humanized code.
 */
class TransLabelTemplateTest extends TestCase
{
    private const VIEWS_DIRECTORY = __DIR__ . '/../../../src/Resources/views';
    private const TEMPLATE = '@LleConfig/_trans_label.html.twig';

    private const GROUP = 'Mail';
    private const LABEL = 'smtp_host';
    private const TRANS_KEY = 'config.Mail.smtp_host';

    public function testATranslationIsDisplayed(): void
    {
        self::assertSame('Mail server', $this->render([self::TRANS_KEY => 'Mail server']));
    }

    public function testATranslationThatContainsConfigDotIsStillDisplayed(): void
    {
        self::assertSame('See config.yaml', $this->render([self::TRANS_KEY => 'See config.yaml']));
    }

    public function testAMissingTranslationFallsBackToTheHumanizedCode(): void
    {
        self::assertSame('Smtp host', $this->render([]));
    }

    /**
     * @param array<string, string> $translations
     */
    private function render(array $translations): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(self::VIEWS_DIRECTORY, 'LleConfig');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new GroupNavigationExtension(new GroupNavigation(), new LabelFormatter(), false));
        // like the translator: an unknown key comes back unchanged
        $twig->addFilter(new TwigFilter('trans', static fn (string $key): string => $translations[$key] ?? $key));

        return trim($twig->render(self::TEMPLATE, ['resource' => Config::create(self::GROUP, self::LABEL)]));
    }
}
