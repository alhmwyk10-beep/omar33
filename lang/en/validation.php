<?php

return [
    'required' => 'The :attribute field is required.',
    'numeric' => 'The :attribute must be a number.',
    'max' => [
        'array' => 'The :attribute field must not have more than :max items.',
        'file' => 'The :attribute file must not be larger than :max kilobytes.',
        'numeric' => 'The :attribute field must not be greater than :max.',
        'string' => 'The :attribute field must not be greater than :max characters.',
    ],
    'min' => [
        'array' => 'The :attribute field must have at least :min items.',
        'file' => 'The :attribute field must be at least :min kilobytes.',
        'numeric' => 'The :attribute field must be at least :min.',
        'string' => 'The :attribute field must be at least :min characters.',
    ],
    'image' => 'The :attribute field must be an image.',
    'mimes' => 'The :attribute field must be a file of type: :values.',
    'unique' => 'The :attribute has already been taken.',
    'regex' => 'The :attribute format is invalid.',
    'in' => 'The selected :attribute is invalid.',
    'attributes' => [
        'plate_number' => 'plate number',
        'vehicle_type' => 'vehicle type',
        'name' => 'name',
        'phone' => 'phone',
        'date' => 'date',
        'profile_image' => 'profile photo',
        'id_image' => 'ID image',
        'license_image' => 'license image',
        'id_card_image' => 'ID card image',
        'passport_image' => 'passport image',
        'role_id' => 'role',
        'display_name' => 'display name',
        'description' => 'description',
    ],
];
