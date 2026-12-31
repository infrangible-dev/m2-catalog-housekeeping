# Infrangible Catalog Housekeeping

Finds what is left over in the catalog after years: image files without a product, values that Magento no longer reads,
attributes nobody fills in and products nobody can find. Unused images and values can be deleted, everything else is
only listed.

**Deleted images and values cannot be restored.** Please check the report first and make sure that there is a backup.

## What is found

| Part                                                                | Can be deleted |
|---------------------------------------------------------------------|----------------|
| Files of product images that are used nowhere                       | yes            |
| Entries of the image gallery without a product                      | yes, together with the images |
| Attribute values in the wrong table, after the type of an attribute was changed | yes |
| Own product attributes without any value                            | no             |
| Simple and virtual products that are not visible and belong to no other product | no |
| Configurable products without variants                              | no             |

## Which images are unused

Only files that Magento itself created for products are checked, for example `catalog/product/s/h/shirt.jpg`.
Placeholders, watermarks, resized images and own directories are never touched. A file is used if its path appears in:

- the image gallery of a product or one of its attributes, in any store view,
- the content of CMS pages and blocks, texts of products and categories, widgets or the configuration.

Files that were changed within the last 30 days are kept; the number can be changed. If no product has an image at all,
for example after an incomplete import of the database, no file is checked.

Modules that use product images in their own tables can protect them with the event
`infrangible_catalog_housekeeping_images`: add the paths, for example `s/h/shirt.jpg`, to the value `paths` of the
object `transport`.

## Configuration

Stores > Configuration > Infrangible Solutions > Catalog Housekeeping. By default, the module is disabled, and enabling
it only reports.

| Setting                             | Default     |
|-------------------------------------|-------------|
| Enabled                             | No          |
| Unused Images                       | Only report |
| Unused Images Older Than (Days)     | 30          |
| Unused Attribute Values             | Only report |
| List Unused Attributes and Products | Yes         |

## Running

The cron job `task_catalog_housekeeping` runs every Sunday at 3:00 in the time zone of the default configuration. The
time can be changed under Stores > Configuration > Tasks > Catalog Housekeeping. Infrangible Solutions > Tasks > Runs
lists every run with its log.

To see the results without deleting anything, also while the module is still disabled in the settings:

```bash
bin/magento task:catalog_housekeeping --console --test
```

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-housekeeping
bin/magento module:enable Infrangible_CatalogHousekeeping
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Housekeeping is licensed under the MIT License - see the LICENSE file for details.
