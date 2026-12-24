<?php

namespace urgesta\defaulttext\tests\unit;

use craft\base\ElementInterface;
use PHPUnit\Framework\TestCase;
use urgesta\defaulttext\fields\DefaultText;
use urgesta\defaulttext\services\DefaultResolver;

class FieldTest extends TestCase
{
    protected function setUp(): void
    {
        DefaultResolver::$renderer = static fn (string $twig, array $vars): string => str_replace('{{ element.title }}', (string)($vars['element']->title ?? ''), $twig);
    }

    protected function tearDown(): void
    {
        DefaultResolver::$renderer = null;
    }

    private static function field(array $config = []): DefaultText
    {
        return new DefaultText($config + ['handle' => 'blurb', 'defaultText' => 'Starter']);
    }

    /** A stand-in for an element: unit tests run without a Craft app, so a real Entry cannot be built. */
    private function entry(?int $id, string $title = 'Cats', bool $draft = false): ElementInterface
    {
        $e = $this->createStub(ElementInterface::class);
        $e->method('getId')->willReturn($id);
        $e->method('getIsUnpublishedDraft')->willReturn($draft);
        $e->title = $title;
        return $e;
    }

    public function testDisplayNameSaysDefault(): void
    {
        $this->assertStringContainsString('default', DefaultText::displayName());
    }

    public function testSettingsKeepCraftsOwnAndAddThree(): void
    {
        $attrs = self::field()->settingsAttributes();
        foreach (['defaultText', 'defaultIsTwig', 'saveDefault', 'multiline', 'charLimit', 'placeholder'] as $a) {
            $this->assertContains($a, $attrs);
        }
    }

    public function testLiveEntryWithNoTextReadsAsTheDefault(): void
    {
        $f = self::field();
        $this->assertSame('Starter', $f->normalizeValue(null, $this->entry(7)));
    }

    public function testLiveEntryWithTextKeepsIt(): void
    {
        // Craft's own value clean-up needs a running app for stored text, so this goes through the request path.
        $this->assertSame('Mine', self::field()->normalizeValueFromRequest('Mine', $this->entry(7)));
    }

    public function testLiveBlankBoxOnSaveStillReadsAsTheDefault(): void
    {
        $this->assertSame('Starter', self::field()->normalizeValueFromRequest('', $this->entry(7)));
        $this->assertSame('Typed', self::field()->normalizeValueFromRequest(' Typed ', $this->entry(7)));
    }

    public function testSavedModePrefillsOnlyANewEntry(): void
    {
        $f = self::field(['saveDefault' => true]);
        $this->assertSame('Starter', $f->normalizeValue(null, $this->entry(null)));
        $this->assertNull($f->normalizeValue(null, $this->entry(7)), 'an existing entry with no text stays blank');
        $this->assertSame('Mine', $f->normalizeValueFromRequest('Mine', $this->entry(null)));
    }

    public function testSavedModePrefillsAnUnpublishedDraftToo(): void
    {
        // The control panel makes the draft (with an id) before it shows the form.
        $f = self::field(['saveDefault' => true]);
        $this->assertSame('Starter', $f->normalizeValue(null, $this->entry(5, 'Cats', true)));
    }

    public function testSavedModeSentinelKeepsAClearedDraftBlank(): void
    {
        // A cleared box is stored as an empty string, and an empty string read back stays blank.
        $f = self::field(['saveDefault' => true]);
        $this->assertNull($f->normalizeValue('', $this->entry(5, 'Cats', true)));
    }

    public function testSavedModeStoresAnEmptyStringForABlankNewEntry(): void
    {
        $f = self::field(['saveDefault' => true]);
        $this->assertSame('', $f->serializeValue(null, $this->entry(null)));
        $this->assertSame('', $f->serializeValue(null, $this->entry(5, 'Cats', true)));
    }

    public function testSavedModeKeepsABlankBoxBlank(): void
    {
        $this->assertNull(self::field(['saveDefault' => true])->normalizeValueFromRequest('', $this->entry(null)));
    }

    public function testNoDefaultMeansPlainTextBehaviour(): void
    {
        $f = self::field(['defaultText' => '']);
        $this->assertNull($f->normalizeValue(null, $this->entry(7)));
        $this->assertSame('x', $f->normalizeValueFromRequest(' x ', $this->entry(7)));
        $this->assertNull($f->normalizeValueFromRequest('', $this->entry(7)));
    }

    public function testTwigDefaultSeesTheEntry(): void
    {
        $f = self::field(['defaultText' => 'About {{ element.title }}', 'defaultIsTwig' => true]);
        $this->assertSame('About Dogs', $f->normalizeValue(null, $this->entry(7, 'Dogs')));
    }

    public function testTwigDefaultIsNotRunWhenTheSwitchIsOff(): void
    {
        $f = self::field(['defaultText' => 'About {{ element.title }}', 'defaultIsTwig' => false]);
        $this->assertSame('About {{ element.title }}', $f->normalizeValue(null, $this->entry(7, 'Dogs')));
    }

    public function testASingleLineFieldFlattensAMultiLineDefault(): void
    {
        $f = self::field(['defaultText' => "one\ntwo"]);
        $this->assertSame('one two', $f->normalizeValue(null, $this->entry(7)));
        $f = self::field(['defaultText' => "one\ntwo", 'multiline' => true]);
        $this->assertSame("one\ntwo", $f->normalizeValue(null, $this->entry(7)));
    }

    public function testABrokenTwigDefaultIsBlankNotACrash(): void
    {
        DefaultResolver::$renderer = static function (): string {
            throw new \RuntimeException('boom');
        };
        $f = self::field(['defaultText' => '{{ x }}', 'defaultIsTwig' => true]);
        $this->assertNull($f->normalizeValue(null, $this->entry(7)));
    }

    public function testGraphQlTypeIsAString(): void
    {
        $this->assertSame('string|null', DefaultText::phpType());
        $this->assertSame(['type' => 'string'], self::field()->getInputSchema());
    }
}
