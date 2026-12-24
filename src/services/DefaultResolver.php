<?php

namespace urgesta\defaulttext\services;

/**
 * Turns the default set in the field's settings into the text an entry gets.
 *
 * The renderer is a callable that takes a Twig string and its variables and returns the printed text.
 * The plugin sets it to Craft's own Twig renderer, in site template mode. Tests set it to a plain function.
 */
class DefaultResolver
{
    /** @var (callable(string, array<string, mixed>): string)|null */
    public static $renderer = null;

    /** @var string|null The last error, for the admin message on the entry form */
    public static ?string $lastError = null;

    /**
     * @param string $default The default from the field's settings
     * @param bool $twig Whether the default is a Twig string
     * @param array<string, mixed> $vars Variables for Twig (element, field)
     * @param bool $multiline Whether line breaks are kept
     * @return string|null The text, or null when there is no default or it prints nothing
     */
    public static function resolve(string $default, bool $twig, array $vars = [], bool $multiline = false): ?string
    {
        self::$lastError = null;
        $text = $default;

        if ($twig && trim($default) !== '') {
            if (self::$renderer === null) {
                self::$lastError = 'No renderer is set.';
                return null;
            }
            try {
                $text = (self::$renderer)($default, $vars);
            } catch (\Throwable $e) {
                self::$lastError = $e->getMessage();
                return null;
            }
        }

        return self::clean($text, $multiline);
    }

    /** Same clean-up Craft's own Plain Text field applies to a value, and one line only when line breaks are off. */
    public static function clean(string $text, bool $multiline): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if (!$multiline) {
            $text = trim((string)preg_replace('/\s*\n\s*/', ' ', $text));
        }
        return $text !== '' ? $text : null;
    }

    /**
     * What goes into the database for a value, when the default is kept live: nothing at all if the value is
     * just the default, so a later change to the default reaches every entry that never had its own text.
     */
    public static function storedValue(?string $value, ?string $currentDefault, bool $saveDefault): ?string
    {
        if ($saveDefault) {
            return $value;
        }
        return ($value !== null && $value === $currentDefault) ? null : $value;
    }
}
