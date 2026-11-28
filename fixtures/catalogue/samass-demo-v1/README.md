# Approved demonstration catalogue

This repository-owned package contains the three original catalogue CSVs and126
approved demonstration media files. Filenames, image relationships and media bytes
match the owner-approved `Samass-Preview-Assets` source. The CSV records, columns
and UTF-8 BOMs are preserved; record separators are canonical LF. Explicit per-file
`text eol=lf` rules in the root `.gitattributes` preserve those bytes in Git exports
and fresh checkouts, overriding `core.autocrlf`/`core.eol` preferences. There is no
CRLF requirement in the existing `fgetcsv` importer. `manifest.json` records the size
and SHA-256 of all129 payload files. `README.txt` is the unmodified original note.
This is synthetic merchandise/presentation data, not customers, transactions,
verified sellers, production uploads or evidence of trading. Six product visuals
remain provisional as flagged in the CSV. Prices/specifications are illustrative.

The three CSV checksums refer to their canonical LF bytes, including the existing
UTF-8 BOM. Do not manually convert fixture CSVs to CRLF; the byte verifier will
correctly reject that change. The media checksums and importer mappings are
unchanged. This policy does not affect other project CSVs or general Git settings.

From any checkout root with PHP8.4 and its standard mbstring/image support:

```powershell
& 'C:\php84\php.exe' tools/catalogue/verify-demo.php
```

This standalone command needs no `.env`, vendor, sibling assets directory or
database. It verifies every checksum, CSV/image relationship, image type,
identifier, FCFA value and the inactive/no-credential demo-shop mapping. It does
not bootstrap Laravel, write installed media or import records. Source tests use
this same package rather than a user-specific absolute path.

For an independently authorized local import, the existing command remains:

```powershell
php artisan samass:import-demo
php artisan samass:import-demo --apply
```

These are documentation, NOT authorization or a current-task operation. Even the
first command connects to MariaDB. The importer retains its existing canonical
workspace/local server/target/account/settings, backup, collision and preservation
guards. `--apply` writes records and copies media to ignored public storage; it
requires separate target-specific approval and verified backups. Do not run it as
part of checkout/setup, tests, migrations or this Git checkpoint. No production
database, real upload, credential, backup or actual customer record belongs here.

The129 payload files are canonical source copies needed by a clean checkout.
Installed `storage/app/public` copies remain ignored runtime outputs; do not add
that directory or the `public/storage` link to Git. Existing homepage artwork and
page-reference assets are reused in place and were not copied into this package.
