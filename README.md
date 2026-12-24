# Prefilled Text, for Craft

Prefilled Text adds one field type to Craft CMS 5: a Plain Text field with a default. When an author has not typed anything, the field gives your default instead. The default can be plain text or Twig, so it can use the entry's own title, the site name, the year or anything else Twig can reach.

The plugin stores nothing of its own, creates no tables, makes no call to an outside server and collects no data.

## Requirements

- Craft CMS 5.0 or later
- PHP 8.2 or later

## Install

From the Plugin Store, search for "Prefilled Text", or from a terminal in your Craft project:

```
composer require urgesta/craft-default-text
php craft plugin/install urgesta-default-text
```

## Use

1. In Settings, Fields, add a field and pick "Plain Text (with default)".
2. Type the default text. Switch on "The default is Twig" if it holds Twig.
3. Choose how the default is kept (see below).
4. Add the field to a layout as usual.

All of Craft's own Plain Text settings are still there: placeholder, character or byte limit, line breaks, initial rows, monospace and the enlarged UI mode. In your templates, `entry.blurb` is a plain string, as it is for Craft's own field.

## Two ways to keep the default

The switch "Save the default into new entries" decides.

**Off (the default): the default stays live.** An entry with no text of its own reads as the default, and nothing is written to the database for it. Change the default in the field settings and every entry without its own text changes with it. In the control panel the default shows as grey placeholder text, so authors can see what visitors will get. An author who types the same text as the default gets the same result as one who types nothing.

**On: the default is saved into the entry.** A new entry starts with the default already typed into the field, and it is saved with the entry like any other text. Changing the default later does not touch entries that already exist. If an author clears the box, it stays empty. Entries that existed before you added the field are not filled in.

## Twig in the default

Switch on "The default is Twig" and the default gets two variables:

- `element`: the entry being edited. On a new entry it has no id yet and its title may be empty.
- `field`: the field.

The default runs in your site templates mode, so your own functions and variables are available. Examples:

```twig
{{ element.title }} | {{ currentSite.name }}
```

```twig
Copyright {{ now|date('Y') }} {{ siteName }}
```

Things to know:

- The text is not HTML-escaped. It is plain text, as for any Plain Text field, and Craft's templates escape it when you print it.
- A field that does not allow line breaks turns line breaks in the default into single spaces. A multi-line field keeps them.
- Only users who can change field settings (admins) can write the default. Twig that is not valid is refused on the settings page. If it fails at run time (a missing variable, say), the field falls back to empty, and an admin sees the error under the field.
- In live mode the Twig runs each time the field is read for an entry that has no text of its own. Keep it light on pages that list many entries.

## GraphQL

The field is a string in GraphQL, as Craft's own Plain Text field is. In live mode a query returns the default for an entry with no text of its own. The field's mutation argument is the same as Craft's own.

## Limits you should know about

- In live mode the default is not in the database, so an element query that filters on the field (`.blurb('Welcome')`) and the control panel's search see only text that authors typed.
- In saved mode, a new entry made in code gets the default whenever the field has no text, including when you set it to `null` or an empty string on purpose. Craft treats both as empty. Saving a blank box in the control panel, on the other hand, keeps it blank.

## Support

Questions and bug reports: the issues page of the plugin's GitHub repository. Prefilled Text is free to try in development and staging, as every Craft plugin is.
