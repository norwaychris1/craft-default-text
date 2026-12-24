<?php

namespace urgesta\defaulttext;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use craft\web\View;
use urgesta\defaulttext\fields\DefaultText;
use urgesta\defaulttext\services\DefaultResolver;
use yii\base\Event;

/**
 * Prefilled Text: a plain text field that falls back to a default the author sets, with Twig in the default.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public function init(): void
    {
        parent::init();

        // Run the default through Craft's own Twig, in site template mode so site functions and variables work.
        DefaultResolver::$renderer = static function (string $twig, array $vars): string {
            return Craft::$app->getView()->renderString($twig, $vars, View::TEMPLATE_MODE_SITE);
        };

        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            static function (RegisterComponentTypesEvent $event) {
                $event->types[] = DefaultText::class;
            }
        );
    }
}
