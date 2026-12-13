# Fields as Filters

A Joomla system plugin that turns selected Joomla article custom fields into database-backed filters for Category Blog and Category List menu items.

The plugin keeps Joomla's standard `com_content` category layouts and pagination while applying custom-field constraints in the database query, before pagination is calculated.

## Development status

The initial feature set is implemented. It supports List and Checkboxes article custom fields, Category Blog and Category List menu items, URL-based filter preselection, and template overrides.

It is still under active development and needs wider testing on different Joomla installations, particularly multilingual sites and sites using restricted custom-field access levels. It should not yet be considered a production release.

## Requirements and supported fields

- Joomla 6.x (initial development target: Joomla 6.2)
- PHP version supported by the targeted Joomla release
- Published article custom fields of type **List** or **Checkboxes**

Each configured rule targets one Category Blog or Category List menu item and selects the custom fields to display as filters. Filter options are drawn from values assigned to published articles directly in that menu item's main category; child categories are not included.

The plugin displays both supported field types as checkbox filters. Joomla's Checkboxes field type can store multiple values for an article.

## How filter selections are combined

When more than one option is selected within the same filter, those options are combined using **OR**. When selections are made in different filters, the filters are combined using **AND**.

For example, if the selected options are Colour = Green, Material = Linen or Polycotton, and Size = Medium, the resulting condition is:

```text
Colour = Green
AND (Material = Linen OR Material = Polycotton)
AND Size = Medium
```

An article must therefore match the selected Colour and Size, and it must match at least one of the selected Material options.

## Filter display

The checkbox options within each custom-field filter are displayed horizontally and wrap onto additional lines when needed. This keeps each filter group compact while remaining responsive on smaller screens.

The default markup uses Joomla's Bootstrap utility classes:

```html
<div class="d-flex flex-wrap gap-3">
```

To change the presentation, create a template override at `templates/YOUR_TEMPLATE/html/plg_system_customfilters/default.php` and adjust the classes there. For example, use `flex-column` instead of `flex-wrap` to stack the options vertically.

## Preselecting filters with a URL

You can create a link that opens a configured category menu item with one or more custom-field filters already selected. Use the Joomla custom-field IDs in the `cf` query parameter, with each selected value supplied as a separate array parameter.

For example, assuming the Colour field has ID `13`, the Size field has ID `14`, the category ID is `2`, and the menu item ID is `123`:

```text
index.php?option=com_content&view=category&layout=blog&id=2&Itemid=123&cf[13][]=r&cf[13][]=g&cf[14][]=s
```

This example preselects the values `r` and `g` for Colour and `s` for Size. Replace the example IDs and values with those used by your site. Multiple values for a field must be supplied as separate `cf[FIELD_ID][]` parameters; comma-separated values are not supported.

## Repository structure

The installable plugin lives in `plg_system_customfilters`. The repository also contains packaging and release workflows, documentation and the update manifest.

## Development

Work is carried out on feature branches. The `main` branch is reserved for explicitly approved releases.

## License

GNU General Public License version 2 or later.
