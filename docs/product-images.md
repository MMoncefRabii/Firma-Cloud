# Product image storage migration

Product images are kept outside the web root and delivered by the public
`app_product_image` endpoint. The endpoint only serves a product's stored,
randomized PNG key; it does not accept a filesystem path from the request.

## Configuration

`PRODUCT_IMAGES_DIRECTORY` can point to a persistent directory outside `public/`.
If it is unset, the application uses `var/product-images`. Configure a persistent
absolute directory in deployments where `var/` is ephemeral. The storage service
rejects directories that resolve under the public web root.

The PHP GD extension is required for image decoding and PNG re-encoding.

## Existing installations

1. Take a full database backup and a backup of `public/uploads/images`. Keep both
   outside the public directory and verify that the backups are readable.
2. Deploy the application code while retaining the legacy image files.
3. Inspect the migration plan:

   ```text
   php bin/console app:product-images:migrate --dry-run
   ```

4. Run the migration with a new product-reference backup path outside the public directory.
   The command saves each product ID and previous image value before updating
   any rows, converts supported legacy images, and only then writes the Apache
   access-denial file:

   ```text
   php bin/console app:product-images:migrate --confirm --backup-file="C:\secure-backups\product-images-before-migration.json"
   ```

   Keep both backups and the original files until the new product pages have
   been verified. The command reports missing or unsupported files and does
   not block access if any record fails migration.
5. On Apache, `public/uploads/images/.htaccess` denies direct requests after a
   successful migration. Symfony can still read files there during migration.
6. Nginx ignores `.htaccess`. Add this rule to the site's server configuration
   after a successful migration:

   ```nginx
   location ^~ /uploads/images/ {
       return 404;
   }
   ```

   Retain the old files until the application is migrated and verified; remove
   them only after a separate backup and a final check that no database records
   or deployment rollback path still depends on them.
