<?php

namespace urgesta\defaulttext\fields;

use Craft;
use craft\base\ElementInterface;
use craft\fields\PlainText;
use craft\helpers\Cp;
use craft\helpers\Html;
use urgesta\defaulttext\services\DefaultResolver;

/**
 * A Plain Text field with a default.
 *
 * Two ways to keep the default (the "Save the default into the entry" switch):
 *
 * - Off (live): an entry with no text of its own reads as the default, and the default is not written to the
 *   database. Change the default and every entry without its own text changes with it. The input shows the
 *   default as grey placeholder text, so authors see what visitors will get.
 * - On (saved): a new entry starts with the default typed into the field, and it is saved with the entry like
 *   any other text. Later changes to the default do not touch entries that already exist.
 *
 * The default can be plain text or Twig. Twig gets `element` (the entry being edited, which has no id yet
 * on a new entry) and `field`, and runs in site template mode.
 */
class DefaultText extends PlainText
{
    /** @var string The default text or Twig string */
    public string $defaultText = '';

    /** @var bool Whether the default is Twig */
    public bool $defaultIsTwig = false;

    /** @var bool Whether the default is written into new entries (true) or only read when the entry has no text (false) */
    public bool $saveDefault = false;

    public static function displayName(): string
    {
        return Craft::t('urgesta-default-text', 'Plain Text (with default)');
    }

    public function settingsAttributes(): array
    {
        return array_values(array_unique(array_merge(parent::settingsAttributes(), ['defaultText', 'defaultIsTwig', 'saveDefault'])));
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = ['defaultText', 'string'];
        $rules[] = [['defaultIsTwig', 'saveDefault'], 'boolean'];
        $rules[] = ['defaultText', 'validateDefaultText'];
        return $rules;
    }

    /** Refuses a default that is not valid Twig, so the mistake shows on the settings page. */
    public function validateDefaultText(): void
    {
        if (!$this->defaultIsTwig || trim($this->defaultText) === '') {
            return;
        }
        try {
            $twig = Craft::$app->getView()->getTwig();
            $twig->parse($twig->tokenize(new \Twig\Source($this->defaultText, 'default')));
        } catch (\Throwable $e) {
            $this->addError('defaultText', Craft::t('urgesta-default-text', 'This is not valid Twig: {message}', ['message' => $e->getMessage()]));
        }
    }

    public function getSettingsHtml(): ?string
    {
        return $this->extraSettingsHtml(false) . parent::getSettingsHtml();
    }

    public function getReadOnlySettingsHtml(): ?string
    {
        return $this->extraSettingsHtml(true) . parent::getReadOnlySettingsHtml();
    }

    private function extraSettingsHtml(bool $readOnly): string
    {
        $t = static fn(string $m): string => Craft::t('urgesta-default-text', $m);
        return Cp::textareaFieldHtml([
                'label' => $t('Default text'),
                'instructions' => $t('The text an entry gets when the author has not typed any. Leave it empty for no default.'),
                'id' => 'default-text',
                'name' => 'defaultText',
                'value' => $this->defaultText,
                'rows' => 3,
                'class' => ['code'],
                'disabled' => $readOnly,
                'errors' => $this->getErrors('defaultText'),
            ]) .
            Cp::lightswitchFieldHtml([
                'label' => $t('The default is Twig'),
                'instructions' => $t('Switch this on to use Twig in the default. It gets `element` (the entry) and `field` variables, for example `{{ element.title }} | {{ currentSite.name }}`.'),
                'id' => 'default-is-twig',
                'name' => 'defaultIsTwig',
                'on' => $this->defaultIsTwig,
                'disabled' => $readOnly,
            ]) .
            Cp::lightswitchFieldHtml([
                'label' => $t('Save the default into new entries'),
                'instructions' => $t('Off: an entry with no text of its own reads as the default, and changing the default changes those entries. On: a new entry starts with the default typed into the field and keeps it, even if the default changes later.'),
                'id' => 'save-default',
                'name' => 'saveDefault',
                'on' => $this->saveDefault,
                'disabled' => $readOnly,
            ]);
    }

    /** The default for this entry, or null. */
    public function resolveDefault(?ElementInterface $element): ?string
    {
        if (trim($this->defaultText) === '') {
            return null;
        }
        return DefaultResolver::resolve(
            $this->defaultText,
            $this->defaultIsTwig,
            ['element' => $element, 'field' => $this],
            $this->multiline
        );
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element): mixed
    {
        // Saved mode stores an empty string when an author blanks the box on a new entry or a draft, so that
        // "blanked on purpose" can be told from "never touched" (null). Craft's own clean-up turns both into null.
        if ($this->saveDefault && $value === '') {
            return null;
        }
        $value = parent::normalizeValue($value, $element);
        if ($value !== null) {
            return $value;
        }
        // Live: every entry without text reads as the default. Saved: only a new entry, or a draft that has
        // not been saved yet (the control panel makes the draft before the form is shown), starts with it.
        if (!$this->saveDefault || $this->isNewElement($element)) {
            return $this->resolveDefault($element);
        }
        return null;
    }

    public function normalizeValueFromRequest(mixed $value, ?ElementInterface $element): mixed
    {
        $value = parent::normalizeValueFromRequest($value, $element);
        // A blank box on save: in live mode the entry keeps reading as the default. In saved mode a blank box
        // means the author cleared it on purpose, so it stays blank.
        if ($value === null && !$this->saveDefault) {
            return $this->resolveDefault($element);
        }
        return $value;
    }

    public function serializeValue(mixed $value, ?ElementInterface $element): mixed
    {
        if (is_string($value) && !$this->saveDefault) {
            $value = DefaultResolver::storedValue($value, $this->resolveDefault($element), false);
        }
        if ($value === null && $this->saveDefault && $this->isNewElement($element)) {
            return '';
        }
        return parent::serializeValue($value, $element);
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        if ($this->saveDefault) {
            return parent::inputHtml($value, $element, $inline);
        }
        // Live: when the entry has no text of its own, show the default as placeholder text and leave the box empty.
        $default = $this->resolveDefault($element);
        $own = ($value !== null && $value === $default) ? null : $value;
        $html = Craft::$app->getView()->renderTemplate('_components/fieldtypes/PlainText/input.twig', [
            'name' => $this->handle,
            'value' => $own,
            'field' => $this,
            'placeholder' => $default ?? ($this->placeholder !== null ? Craft::t('site', $this->placeholder) : null),
            'orientation' => $this->getOrientation($element),
            'disabled' => false,
        ]);
        if (DefaultResolver::$lastError !== null && Craft::$app->getUser()->getIsAdmin()) {
            $html .= Html::tag('p', Html::encode(Craft::t('urgesta-default-text', 'The default failed: {message}', ['message' => DefaultResolver::$lastError])), ['class' => 'error']);
        }
        return $html;
    }

    /** True for an element with no id yet, or an unpublished draft (a new entry in the control panel). */
    private function isNewElement(?ElementInterface $element): bool
    {
        return $element !== null && ($element->getId() === null || $element->getIsUnpublishedDraft());
    }
}
