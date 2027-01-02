<?php

return [
    // Planning assumptions, not measured supplier delivery times. Review locally.
    // Both values are constrained to 1–90 days by InventoryPlanning.
    'lead_days' => (int) env('INVENTORY_LEAD_DAYS', 7),
    'review_days' => (int) env('INVENTORY_REVIEW_DAYS', 7),
];
