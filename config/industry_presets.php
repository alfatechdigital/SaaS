<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Industry Preset Slots
    |--------------------------------------------------------------------------
    |
    | The vocabulary a preset is allowed to decide. A slot that is not listed
    | here is ignored by `App\Support\IndustryPreset::terms()`, so a typo in a
    | preset cannot leak into the UI.
    |
    | Every value is an English sentence that also exists in `lang/en.json`, so
    | the preset itself stays language-neutral: the dictionary decides the words
    | in each language.
    |
    */

    'slots' => [
        'project',
        'lead',
        'content',
        'finance',
        'invoice',
        'portfolio',
        'profile',
        'task',
        'tenant',
        'member',
    ],

    /*
    |--------------------------------------------------------------------------
    | Presets
    |--------------------------------------------------------------------------
    |
    | A preset only renames things. It never grants a feature, changes a
    | permission, or touches tenant data (TBU-PDR-04). The default preset comes
    | from `config('tenancy.defaults.industry')`.
    |
    */

    'presets' => [

        'general' => [
            'label' => 'General',
            'terms' => [
                'project' => 'Work',
                'lead' => 'Inquiries',
                'content' => 'Content',
                'finance' => 'Finance',
                'invoice' => 'Invoices',
                'portfolio' => 'Showcase',
                'profile' => 'Business profile',
                'task' => 'Tasks',
                'tenant' => 'Organization',
                'member' => 'Members',
            ],
        ],

        'software_house' => [
            'label' => 'Software house',
            'terms' => [
                'project' => 'Projects',
                'lead' => 'Leads / CRM',
                'content' => 'Social content',
                'finance' => 'Finance',
                'invoice' => 'Invoices',
                'portfolio' => 'Portfolio',
                'profile' => 'Company profile',
                'task' => 'Tasks',
                'tenant' => 'Company',
                'member' => 'Team',
            ],
        ],

        'agency' => [
            'label' => 'Agency',
            'terms' => [
                'project' => 'Projects',
                'lead' => 'Inquiries',
                'content' => 'Content',
                'finance' => 'Finance',
                'invoice' => 'Invoices',
                'portfolio' => 'Portfolio',
                'profile' => 'Company profile',
                'task' => 'Tasks',
                'tenant' => 'Agency',
                'member' => 'Team',
            ],
        ],

        'retail_umkm' => [
            'label' => 'Retail & SME',
            'terms' => [
                'project' => 'Work',
                'lead' => 'Buyers',
                'content' => 'Promotions',
                'finance' => 'Cashflow',
                'invoice' => 'Invoices',
                'portfolio' => 'Products',
                'profile' => 'Store profile',
                'task' => 'Tasks',
                'tenant' => 'Store',
                'member' => 'Staff',
            ],
        ],

        'school' => [
            'label' => 'School',
            'terms' => [
                'project' => 'Programs',
                'lead' => 'Admissions',
                'content' => 'Announcements',
                'finance' => 'Finance',
                'invoice' => 'Invoices',
                'portfolio' => 'Gallery',
                'profile' => 'School profile',
                'task' => 'Tasks',
                'tenant' => 'School',
                'member' => 'Staff',
            ],
        ],

    ],

];
