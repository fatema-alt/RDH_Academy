<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Granular & Legacy-Compatible Permission Catalog
    |--------------------------------------------------------------------------
    */
    'permissions' => [
        // Overview
        ['name' => 'View Admin Dashboard', 'slug' => 'admin.dashboard', 'group' => 'overview'],

        // Academic Management
        ['name' => 'View Courses', 'slug' => 'courses.view', 'group' => 'courses'],
        ['name' => 'Create Courses', 'slug' => 'courses.create', 'group' => 'courses'],
        ['name' => 'Update Courses & Curriculum', 'slug' => 'courses.update', 'group' => 'courses'],
        ['name' => 'Delete Courses & Lessons', 'slug' => 'courses.delete', 'group' => 'courses'],
        ['name' => 'Publish Courses', 'slug' => 'courses.publish', 'group' => 'courses'],
        ['name' => 'Manage Course Pricing & Variants', 'slug' => 'courses.pricing.manage', 'group' => 'courses'],
        ['name' => 'Manage Courses (Full Legacy)', 'slug' => 'courses.manage', 'group' => 'courses'],

        ['name' => 'View Batches', 'slug' => 'batches.view', 'group' => 'batches'],
        ['name' => 'Create Batches', 'slug' => 'batches.create', 'group' => 'batches'],
        ['name' => 'Update Batches & Attendance', 'slug' => 'batches.update', 'group' => 'batches'],
        ['name' => 'Delete Batches', 'slug' => 'batches.delete', 'group' => 'batches'],
        ['name' => 'Manage Batches (Full Legacy)', 'slug' => 'batches.manage', 'group' => 'batches'],

        ['name' => 'View Instructors', 'slug' => 'instructors.view', 'group' => 'academic'],
        ['name' => 'Manage Instructors', 'slug' => 'instructors.manage', 'group' => 'academic'],
        ['name' => 'Manage Certificates', 'slug' => 'certificates.manage', 'group' => 'academic'],

        // People Management
        ['name' => 'View Students', 'slug' => 'students.view', 'group' => 'students'],
        ['name' => 'Create Students', 'slug' => 'students.create', 'group' => 'students'],
        ['name' => 'Update Students & Enrollments', 'slug' => 'students.update', 'group' => 'students'],
        ['name' => 'Delete Students', 'slug' => 'students.delete', 'group' => 'students'],
        ['name' => 'Manage Student Status & Devices', 'slug' => 'students.status.manage', 'group' => 'students'],
        ['name' => 'Manage Students (Full Legacy)', 'slug' => 'students.manage', 'group' => 'students'],

        // CRM & Admissions
        ['name' => 'View CRM Leads & Carts', 'slug' => 'crm.leads.view', 'group' => 'crm'],
        ['name' => 'Create CRM Leads', 'slug' => 'crm.leads.create', 'group' => 'crm'],
        ['name' => 'Update CRM Leads', 'slug' => 'crm.leads.update', 'group' => 'crm'],
        ['name' => 'Assign CRM Leads', 'slug' => 'crm.leads.assign', 'group' => 'crm'],
        ['name' => 'Delete CRM Leads', 'slug' => 'crm.leads.delete', 'group' => 'crm'],

        // Sales & Finance
        ['name' => 'View Orders & Payments', 'slug' => 'payments.view', 'group' => 'finance'],
        ['name' => 'Verify Payments', 'slug' => 'payments.verify', 'group' => 'finance'],
        ['name' => 'Initiate Refunds', 'slug' => 'payments.refund.initiate', 'group' => 'finance'],
        ['name' => 'Approve Refunds', 'slug' => 'payments.refund.approve', 'group' => 'finance'],
        ['name' => 'Reconcile EPS Payments', 'slug' => 'payments.reconcile', 'group' => 'finance'],
        ['name' => 'Manage Orders & Payments (Full Legacy)', 'slug' => 'orders.manage', 'group' => 'finance'],
        ['name' => 'Manage Coupons & Discounts', 'slug' => 'coupons.manage', 'group' => 'marketing'],

        // Website & Content
        ['name' => 'View Content & Builder', 'slug' => 'content.view', 'group' => 'content'],
        ['name' => 'Manage Content & Settings (Legacy)', 'slug' => 'content.manage', 'group' => 'content'],
        ['name' => 'Manage Site & Gateway Settings', 'slug' => 'settings.manage', 'group' => 'content'],
        ['name' => 'Manage Media Library', 'slug' => 'media.manage', 'group' => 'content'],

        // Communication & Support
        ['name' => 'View Support Tickets', 'slug' => 'support.view', 'group' => 'support'],
        ['name' => 'Reply Support Tickets', 'slug' => 'support.reply', 'group' => 'support'],
        ['name' => 'Manage Support (Full Legacy)', 'slug' => 'support.manage', 'group' => 'support'],

        // Reports & Analytics
        ['name' => 'View Reports & Analytics', 'slug' => 'reports.view', 'group' => 'reports'],
        ['name' => 'Export Reports (CSV)', 'slug' => 'reports.export', 'group' => 'reports'],

        // System & Security
        ['name' => 'View Roles & Permissions', 'slug' => 'security.roles.view', 'group' => 'security'],
        ['name' => 'Manage Roles & Permissions', 'slug' => 'security.roles.manage', 'group' => 'security'],
        ['name' => 'Manage Roles (Legacy)', 'slug' => 'roles.manage', 'group' => 'security'],
        ['name' => 'View Audit & Playback Logs', 'slug' => 'security.audit.view', 'group' => 'security'],
        ['name' => 'View Logs (Legacy)', 'slug' => 'logs.view', 'group' => 'security'],
        ['name' => 'Manage Database Backups', 'slug' => 'backups.manage', 'group' => 'security'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Umbrella -> Granular Permission Implications
    |--------------------------------------------------------------------------
    | If a role holds a legacy umbrella permission, it automatically satisfies
    | the corresponding granular action checks (backward compatibility).
    */
    'umbrella_map' => [
        'courses.manage' => [
            'courses.view', 'courses.create', 'courses.update', 'courses.delete',
            'courses.publish', 'courses.pricing.manage', 'media.manage',
        ],
        'batches.manage' => [
            'batches.view', 'batches.create', 'batches.update', 'batches.delete',
        ],
        'students.manage' => [
            'students.view', 'students.create', 'students.update', 'students.delete',
            'students.status.manage',
        ],
        'orders.manage' => [
            'payments.view', 'payments.verify', 'payments.refund.initiate',
            'payments.refund.approve', 'payments.reconcile', 'coupons.manage',
            'crm.leads.view', 'crm.leads.update', 'crm.leads.delete',
        ],
        'content.manage' => [
            'content.view', 'settings.manage', 'crm.leads.view', 'crm.leads.update',
        ],
        'support.manage' => [
            'support.view', 'support.reply',
        ],
        'roles.manage' => [
            'security.roles.view', 'security.roles.manage',
        ],
        'logs.view' => [
            'security.audit.view', 'backups.manage',
        ],
        'reports.view' => [
            'reports.export',
        ],
    ],
];
