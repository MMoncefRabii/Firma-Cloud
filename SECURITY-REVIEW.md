# Upload handling security review

**Review date:** 2026-12-19  
**Scope:** Upload validation, filenames, size limits, and storage locations.

## Findings

| # | Severity | File | Lines | Finding | Confidence |
|---|---|---|---|---|---|
| 1 | HIGH | [src/Form/ProduitsType.php](src/Form/ProduitsType.php) | 46 | Product edit forms disable file constraints. An authenticated owner can upload HTML, which is stored in the public uploads directory and linked from the product listing; opening it can execute script in the application origin. | 8/10 |

### Finding 1 details

The edit form supplies no file constraints, while the product upload handler stores the uploaded file using `guessExtension()` in the configured images directory. That directory resolves to `public/uploads/images`; the product listing links to the uploaded image. A MIME-derived `.html` extension does not make HTML safe to serve from the application's origin.

**Relevant evidence:**

- [src/Controller/ProduitsController.php](src/Controller/ProduitsController.php), lines 121-130: upload handling and storage.
- [config/services.yaml](config/services.yaml), line 3: images directory is under `public/uploads/images`.
- [templates/FrontOffice/produits/produit.html.twig](templates/FrontOffice/produits/produit.html.twig), lines 35-41: uploaded file is linked from the listing.

**Recommended remediation:** Apply an image allowlist and size limit to every upload path, including edits. Validate the actual image content (preferably decode and re-encode accepted images), and store untrusted uploads outside the web root or serve them from a separate origin with safe response headers.

### Remediation status

Finding 1's upload-validation bypass was addressed on 2026-12-19. Product images are constrained to JPEG, PNG, or GIF files up to 2 MB for both creation and editing; the field remains optional on edits. Accepted files are decoded and re-encoded as randomized PNG files, with dimensions limited before decoding.

Product images are now stored outside the web root (default `var/product-images`) and served by the public `app_product_image` endpoint with a fixed PNG content type and `nosniff`. Legacy public files are retained for rollback, but direct Apache access is denied after successful migration. Nginx deployments must apply the location rule in [docs/product-images.md](docs/product-images.md).

The migration command was run against the configured local database after taking database and image-directory backups. That database contained zero product records, so no image rows were migrated; the command created `public/uploads/images/.htaccess`. Deployment databases must be backed up and migrated in their own environment.

## Equipment upload observations

- [src/Form/EquipementsType.php](src/Form/EquipementsType.php), lines 68-72: the upload limit is 100 MB and the declared MIME allowlist is JPEG, PNG, and WebP.
- [src/Controller/EquipementsController.php](src/Controller/EquipementsController.php), lines 127-132 and 156-179: names are generated with `uniqid()` and use `guessExtension()`; original filenames are not used. `guessExtension()` selects an extension from the detected MIME type and does not, by itself, validate or sanitize file content.
- The equipment handlers save files under `public/uploads/equipements` and record `/uploads/equipements/...` paths. These files are publicly addressable; this is appropriate only if the images are intended to be public.
- The 100 MB cap is confirmed and may be too high for ordinary equipment images, increasing storage and processing resource-exhaustion risk. Select a stricter cap based on the application's actual image requirements.
- The review did not identify an equivalent validation bypass in the equipment upload path. The MIME allowlist is present, but content decoding/re-encoding was not established.

## Additional validation concern

The file constraints in [src/Form/CollaborateurType.php](src/Form/CollaborateurType.php), lines 48-55, and [src/Form/RessourceType.php](src/Form/RessourceType.php), lines 35-42, are assigned only to the `create` group, while their controllers create forms without activating that group. Their upload validation should be checked and enforced for both creation and editing.
