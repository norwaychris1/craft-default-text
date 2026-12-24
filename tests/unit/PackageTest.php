<?php

namespace urgesta\defaulttext\tests\unit;

use PHPUnit\Framework\TestCase;

/** Checks the files the Craft Plugin Store reads. */
class PackageTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public function testComposerJsonFitsThePluginStore(): void
    {
        $c = json_decode(file_get_contents($this->root() . '/composer.json'), true);
        $this->assertSame('craft-plugin', $c['type']);
        $this->assertSame('proprietary', $c['license'], 'The Craft License is "proprietary" in composer.json');
        $this->assertArrayNotHasKey('version', $c, 'The version comes from the git tag');
        $this->assertArrayHasKey('craftcms/cms', $c['require']);
        $this->assertSame('urgesta-default-text', $c['extra']['handle']);
        $this->assertSame('urgesta\\defaulttext\\Plugin', $c['extra']['class']);
        $this->assertArrayHasKey('changelogUrl', $c['extra']);
        $this->assertArrayHasKey('documentationUrl', $c['extra']);
    }

    public function testNameDoesNotUseCraftsTrademarkOrARivalsName(): void
    {
        $c = json_decode(file_get_contents($this->root() . '/composer.json'), true);
        $name = strtolower($c['extra']['name']);
        $this->assertStringNotContainsString('craft', $name);
        $this->assertStringNotContainsString('default text', $name);
    }

    public function testLicenseIsTheCraftLicense(): void
    {
        $l = file_get_contents($this->root() . '/LICENSE.md');
        $this->assertStringStartsWith('# The Craft License', $l);
        $this->assertStringContainsString('Copyright © Urgesta AS', $l);
    }

    public function testChangelogHeadingsUseCraftsFormat(): void
    {
        preg_match_all('/^## (.+)$/m', file_get_contents($this->root() . '/CHANGELOG.md'), $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $h) {
            $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+(\.\d+)? - (\d{4}-\d{2}-\d{2}|Unreleased)$/', $h);
        }
    }

    public function testBuyerTextHasNoEmDashEmailAddressOrSiteName(): void
    {
        foreach (['README.md', 'CHANGELOG.md', 'STORE.md'] as $f) {
            $t = file_get_contents($this->root() . '/' . $f);
            $this->assertStringNotContainsString("\u{2014}", $t, $f);
            $this->assertDoesNotMatchRegularExpression('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $t, $f);
            foreach (['selfpublishingmadeeasynow', 'powerlists', 'chrisbaird'] as $site) {
                $this->assertStringNotContainsStringIgnoringCase($site, $t, $f);
            }
        }
    }

    public function testEveryPhpFileHasTheRightNamespace(): void
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root() . '/src'));
        $n = 0;
        foreach ($it as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $n++;
            $this->assertStringContainsString('namespace urgesta\\defaulttext', file_get_contents($file->getPathname()));
        }
        $this->assertGreaterThan(1, $n);
    }

    public function testIconExists(): void
    {
        $this->assertFileExists($this->root() . '/src/icon.svg');
        $this->assertStringContainsString('<svg', file_get_contents($this->root() . '/src/icon.svg'));
    }
}
