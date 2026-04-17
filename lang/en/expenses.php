<?php

return [
    'title' => 'Expense',
    'title_plural' => 'Expenses',
    'assignment_summary_trip' => 'This expense will be attached to your latest trip: :label (ID #:id).',
    'create_trip_first_driver' => 'Create at least one trip first. Expenses are linked to your most recent trip.',
    'driver_account_missing_link' => 'Your user account must have a linked driver profile. Ask an administrator to set “Linked driver” on your user.',
    'edit_blocked_maintenance' => 'This expense is linked to a maintenance record. Edit or delete it from Maintenance.',
    'delete_blocked_maintenance' => 'This expense is linked to maintenance. Delete the maintenance record instead.',
    'fields' => [
        'trip_id' => 'Trip',
        'amount' => 'Amount',
        'type' => 'Type',
        'description' => 'Description',
        'maintenance_id' => 'Maintenance ID',
        'office_rent_amount' => 'Office rent',
        'office_rent_receipt' => 'Office rent receipt (image)',
        'scale_rent_amount' => 'Scale rent',
        'scale_rent_receipt' => 'Scale receipt (image)',
        'fuel_invoice' => 'Fuel invoice (image)',
        'office_cost' => 'Office',
        'road_cost' => 'Road',
        'border_cost' => 'Border',
        'maintenance_cost' => 'Maintenance',
        'fuel_cost' => 'Fuel',
        'notes' => 'Notes',
    ],
    'types' => [
        'maintenance' => 'Maintenance',
        'fuel' => 'Fuel',
        'other' => 'Other',
    ],
];
