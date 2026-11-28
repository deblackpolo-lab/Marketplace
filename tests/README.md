# Source-only checkpoint checks

## Seller draft functional checks (2026-11-28)

See [the current functional handoff](../docs/SELLER_DRAFT_PRODUCTS.md) for limits.
This is a separate, explicitly SQLite-only process. It never loads .env or a
Laravel application, and cannot use the native MySQL driver. It tests actual
Eloquent transactions and private temporary files; it is not MariaDB concurrency
or signed-in browser acceptance. Do not run the default Feature suite.

```powershell
$draftFlags = @('-n','-d','extension_dir=C:/php84/ext',
  '-d','extension=mbstring','-d','extension=pdo_sqlite',
  '-d','extension=fileinfo','-d','extension=gd','-d','allow_url_fopen=0',
  '-d','disable_functions=fsockopen,pfsockopen,stream_socket_client,stream_socket_server,socket_create,socket_connect,curl_init,curl_exec,curl_multi_init,curl_multi_exec')
& 'C:\php84\php.exe' @draftFlags vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap tests/draft-products-bootstrap.php --do-not-cache-result tests/Feature/SellerDraftProductTest.php
```

The existing database-disabled source flags below are still required for
DraftProductMigrationTest and the existing Stage19, route and presentation checks.
The migration test only compiles MariaDB/MySQL SQL; it executes no SQL. New route/
EN-FR checks live in Stage18SellerBoundaryTest and keep its existing profile and
native safeguards. Optional SAMASS_DRAFT_VISUAL_DIRECTORY exports fictional HTML
only into an existing directory under storage/app/private; it does not start a
server, authenticate or provide native browser acceptance. Leave it unset normally.

Use PHP8.4 with locked dependencies. Do not run ordinary/default Feature or native
suites against an existing environment: test mode alone does not isolate data.
The existing `tests/stage19-bootstrap.php` requires database classes and network
functions to be disabled before Composer/PHPUnit autoload. In PowerShell:

```powershell
$sourceFlags = @('-d','disable_classes=PDO,mysqli,SQLite3',
  '-d','disable_functions=mysqli_connect,mysqli_real_connect,pg_connect,pg_pconnect,oci_connect,oci_pconnect,odbc_connect,odbc_pconnect,sqlite_open,sqlite_popen,sqlsrv_connect,fsockopen,pfsockopen,stream_socket_client,stream_socket_server,socket_create,socket_connect,curl_init,curl_exec,curl_multi_init,curl_multi_exec',
  '-d','allow_url_fopen=0')
& 'C:\php84\php.exe' @sourceFlags vendor/phpunit/phpunit/phpunit --configuration phpunit.stage19.xml --do-not-cache-result tests/Unit/AdminPresentationTest.php tests/Unit/CustomerAccountPagesTest.php tests/Unit/Stage19ProductReadListTest.php tests/Unit/DemoCatalogueTest.php
& 'C:\php84\php.exe' @sourceFlags vendor/phpunit/phpunit/phpunit --configuration phpunit.stage19.xml --do-not-cache-result tests/Feature/Stage18SellerBoundaryTest.php --filter 'testEightRoutesHaveDistinctMethodsAndCompleteEffectiveContracts|testNineAdditionalPresentationRoutesKeepExactReadOnlyBoundaries'
& 'C:\php84\php.exe' @sourceFlags vendor/phpunit/phpunit/phpunit --configuration phpunit.stage19.xml --do-not-cache-result tests/Feature/Stage17AuthorizationBoundaryTest.php --filter 'testEveryRegisteredRouteAndMethodPassesOnlyItsApprovedBoundary|testCustomerPresentationRoutesKeepFoundationAndAnonymousDenialBeforePdo|testCustomerPresentationDoesNotExpandTheStage19ProductReadRuntime'
& 'C:\php84\php.exe' tools/catalogue/verify-demo.php
node --test tests/Unit/Stage19BrowserPortabilityTest.cjs tests/Unit/Stage18BrowserResourcesTest.cjs tests/Unit/Stage18CsrfTransportTest.cjs
```

These are in-memory/source checks, not native database, login, live browser,
production or end-to-end acceptance. The complete route, authorization, CSRF,
ownership, product-read and sample-isolation tests remain published. Native-entry
tests still require their separate reviewed execution packet and owner authority;
do not add them to the source-only commands above.

## Optional historical Stage19C1 coordinator contracts

`Stage19BrowserEvidenceTest.cjs` and `Stage19BrowserOfflineFixture.cjs` are retained
source for an optional machine-specific/native-harness investigation, not mandatory application-security tests
in the portable publication workflow above. They test frozen/private coordinator
artifacts that are not shipped. They are intentionally excluded from that workflow,
not silently skipped or deleted. No live Stage19C1 acceptance is claimed.

When separately authorized to inspect the historical harness, reviewers must
provide both `SAMASS_STAGE19_BROWSER_SOURCE` (reviewed corrected coordinator) and
`SAMASS_STAGE19_BROWSER_ORIGINAL` (reviewed frozen original `browser.cjs`, with its
original sibling `STOP.json`). The VM uses strict filesystem/transport doubles;
no original artifact should ever be executed directly. There is no implicit local
user path, discovery of backups or credential fallback. Missing inputs fail
explicitly BEFORE reading a source file. Do not set either variable for the
portable workflow. Existing private artifacts and all STOP evidence stay private
and immutable; they are not copied into tests or Git.

This publication decision does not waive any required native-harness security
qualification before a future authorized live attempt. Such acceptance remains a
separate incomplete milestone and must not be reported as passing here.
