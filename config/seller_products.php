<?php

return [
    // Source foundation only. No routes or catalogue changes are activated here.
    'enabled' => false,
    // Source is implemented; retained-database migration, scoped grants and runtime activation are separate.
    'drafts_enabled' => false,
    'admin_review_enabled' => false,
    'product_reviewer_admin_ids' => [],
    'stock_adjustments_enabled' => false,

    // Trusted, explicit owner-scoped authority; a legacy vendor/reviewer label is insufficient.
    'stock_adjuster_client_ids' => [],

    // Pending owner decision for Stage19B. Tests may exercise the proposed
    // whole_units algorithm explicitly; configuration alone never authorizes SQL.
    'stock_unit' => null,
];
