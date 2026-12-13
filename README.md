# Custom Filters

A Joomla system plugin to add database-backed custom-field filters to selected Joomla Category Blog menu items.

The goal is to retain Joomla's standard `com_content` category blog, article layouts and pagination while applying custom-field constraints in the database query, before pagination is calculated.

## Development status

**Proof of concept.** The first milestone is to establish a safe way to customise the `com_content` Articles model query from a system plugin without maintaining a fork or copy of Joomla core code.

The extension is not yet ready for production use.

## Planned behaviour

- Configure the menu items on which filtering is enabled.
- Configure the custom fields used as filters.
- Generate filter controls and their options dynamically from Joomla custom fields.
- Support multiple selected values within a field using OR logic.
- Combine selections across different fields using AND logic.
- Apply filtering in SQL so Joomla's normal pagination and total-result count remain correct.
- Leave all unconfigured menu items and other component views untouched.

## Filter display

The checkbox options within each custom-field filter are displayed horizontally and wrap onto additional lines when needed. This keeps each filter group compact while remaining responsive on smaller screens.

The default markup uses Joomla's Bootstrap utility classes:

```html
<div class="d-flex flex-wrap gap-3">
```

To change the presentation, create a template override at `templates/YOUR_TEMPLATE/html/plg_system_customfilters/default.php` and adjust the classes there. For example, use `flex-column` instead of `flex-wrap` to stack the options vertically.

## Repository structure

The installable plugin lives in `plg_system_customfilters`. The repository also contains packaging and release workflows, documentation and the update manifest.

## Development

Work is carried out on feature branches. The `main` branch is reserved for explicitly approved releases.

## Requirements

- Joomla 6.x (initial development target: Joomla 6.2)
- PHP version supported by the targeted Joomla release

## License

GNU General Public License version 2 or later.
