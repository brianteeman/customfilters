# Fields as Filters

A Joomla system plugin that turns selected Joomla article custom fields into database-backed filters for Category Blog and Category List menu items.

The plugin keeps Joomla's standard `com_content` category layouts and pagination while applying custom-field constraints in the database query, before pagination is calculated.

> [!WARNING]
> This plugin replaces the Joomla MVC model used by `com_content` for the supported category views. Other plugins that extend, override or otherwise modify the `com_content` MVC model may conflict with this plugin or may stop working while it is enabled. Test the plugin alongside any other extensions that modify `com_content` before using it on a live site.

## Requirements and supported fields

- Joomla 6.x (initial development target: Joomla 6.2)
- PHP version supported by the targeted Joomla release
- Published article custom fields of type **List** or **Checkboxes**

Each configured rule targets one Category Blog or Category List menu item and selects the custom fields to display as filters. Filter options are drawn from values assigned to published articles directly in that menu item's main category; child categories are not included.

The plugin displays both supported field types as checkbox filters. Joomla's Checkboxes field type can store multiple values for an article.

Choose the custom-field type according to how the information is used:

- Use a **List** field when an article can have only one value for that field. For example, an article might have one Size: Small, Medium or Large.
- Use a **Checkboxes** field when an article can have more than one value for that field. For example, an article might be made from both Cotton and Wool.

Both field types are displayed as checkbox filters on the category page, but the underlying custom-field type determines whether an article can have one value or multiple values.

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

You can create a link that opens a configured category menu item with one or more custom-field filters already selected. The query parameter name is the custom field's Joomla `name`. Values are based on the displayed option labels, converted to lowercase URL-friendly strings; they are not the underlying values stored in the database. Multiple selections for the same field are comma-separated.

For example:

```text
/blog-test?colour=green,red&material=linen&size=medium
```

This example selects the displayed options Green and Red for Colour, Linen for Material, and Medium for Size. The plugin translates these URL values back to the corresponding stored custom-field values when filtering articles. The SEF menu route identifies the menu item, so the URL does not need an `Itemid` query parameter. A comma is reserved as the separator between multiple selected values.

## Repository structure

The installable plugin lives in `plg_system_customfilters`. The repository also contains packaging and release workflows, documentation and the update manifest.

## Making a release

Releases are built and published automatically by GitHub Actions when a version tag is pushed. The release workflow creates the installable `plg_system_customfilters.zip` from the contents of `plg_system_customfilters/` and attaches it to a GitHub Release. Joomla's update manifest points to the ZIP attached to the latest release.

To publish a release:

1. Update the version number in `plg_system_customfilters/customfilters.xml`, `plg_system_customfilters/update.xml` and `plg_system_customfilters/changelog.xml`. Make sure the version numbers match.
2. Add a new `<changelog>` entry at the top of `plg_system_customfilters/changelog.xml`, including the release date, a short description and the changes in that release. Keep previous entries so the file remains a history of releases.
3. Commit and push those changes to `main`.
4. Create and push a tag matching the version, prefixed with `v`. For example, for version `1.0.0-alpha`:

   ```bash
   git tag v1.0.0-alpha
   git push origin v1.0.0-alpha
   ```

5. Check the **Actions** tab on GitHub to confirm that the release workflow completed. The workflow creates the GitHub Release and uploads `plg_system_customfilters.zip`.

Do not create the GitHub Release or upload the ZIP manually; pushing the version tag triggers the release workflow.

### Pre-release reminder

Before the final release, review whether the filter JavaScript should be moved into Joomla's Web Asset Manager rather than being included directly in the page template.

## Development

Work is carried out on feature branches. The `main` branch is reserved for explicitly approved releases.

## License

GNU General Public License version 2 or later.
