<?php

declare(strict_types=1);

// Reuse the immutable source-only guards. No dotenv, native credentials or SQL.
require_once __DIR__.'/stage17-bootstrap.php';
define('STAGE18_SOURCE_ONLY', true);
require_once __DIR__.'/Support/Stage18SellerFixtures.php';
