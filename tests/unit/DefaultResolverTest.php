<?php

namespace urgesta\defaulttext\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\defaulttext\services\DefaultResolver;

class DefaultResolverTest extends TestCase
{
    protected function setUp(): void
    {
        DefaultResolver::$renderer = static fn (string $twig, array $vars): string => strtr($twig, ['{{ title }}' => $vars['title'] ?? '']);
        DefaultResolver::$lastError = null;
    }

    protected function tearDown(): void
    {
        DefaultResolver::$renderer = null;
    }

    public function testPlainTextIsReturnedTrimmed(): void
    {
        $this->assertSame('Hello', DefaultResolver::resolve("  Hello \n", false));
    }

    public function testPlainTextIsNotSentToTwig(): void
    {
        DefaultResolver::$renderer = static function (): string {
            throw new \RuntimeException('must not run');
        };
        $this->assertSame('{{ title }}', DefaultResolver::resolve('{{ title }}', false));
    }

    public function testTwigGetsItsVariables(): void
    {
        $this->assertSame('Post: Cats', DefaultResolver::resolve('Post: {{ title }}', true, ['title' => 'Cats']));
    }

    public function testEmptyDefaultGivesNull(): void
    {
        $this->assertNull(DefaultResolver::resolve('', false));
        $this->assertNull(DefaultResolver::resolve('   ', true));
    }

    public function testTwigThatPrintsNothingGivesNull(): void
    {
        $this->assertNull(DefaultResolver::resolve('{{ title }}', true, ['title' => '']));
    }

    public function testATwigErrorGivesNullAndKeepsTheMessage(): void
    {
        DefaultResolver::$renderer = static function (): string {
            throw new \RuntimeException('Variable "x" does not exist');
        };
        $this->assertNull(DefaultResolver::resolve('{{ x.y }}', true));
        $this->assertSame('Variable "x" does not exist', DefaultResolver::$lastError);
        // The next good run clears the message.
        DefaultResolver::$renderer = static fn (): string => 'ok';
        $this->assertSame('ok', DefaultResolver::resolve('{{ z }}', true));
        $this->assertNull(DefaultResolver::$lastError);
    }

    public function testNoRendererIsAnErrorNotACrash(): void
    {
        DefaultResolver::$renderer = null;
        $this->assertNull(DefaultResolver::resolve('{{ x }}', true));
        $this->assertNotNull(DefaultResolver::$lastError);
    }

    public function testLineBreaksAreKeptOnlyWhenMultiline(): void
    {
        $this->assertSame("a\nb", DefaultResolver::resolve("a\r\nb", false, [], true));
        $this->assertSame('a b', DefaultResolver::resolve("a\r\n  b", false, [], false));
    }

    public function testStoredValueLiveDropsTheDefaultItself(): void
    {
        $this->assertNull(DefaultResolver::storedValue('Same', 'Same', false));
        $this->assertSame('Own', DefaultResolver::storedValue('Own', 'Same', false));
        $this->assertNull(DefaultResolver::storedValue(null, 'Same', false));
        $this->assertSame('Own', DefaultResolver::storedValue('Own', null, false));
    }

    public function testStoredValueSavedKeepsEverything(): void
    {
        $this->assertSame('Same', DefaultResolver::storedValue('Same', 'Same', true));
        $this->assertNull(DefaultResolver::storedValue(null, 'Same', true));
    }
}
