<?php

return [
    // Source foundation only. Enablement requires separately approved native acceptance.
    'onboarding_enabled' => false,
    'activation_enabled' => false,

    // Explicit trusted administrator IDs, never legacy roles or request input.
    // Assigning any real reviewer is a separate owner-controlled operation.
    'reviewer_ids' => [],
];
