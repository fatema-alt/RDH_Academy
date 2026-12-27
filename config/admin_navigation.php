<?php

return [
    [
        'heading' => 'Overview',
        'items' => [
            [
                'label' => 'Dashboard',
                'route_name' => 'admin.dashboard',
                'active_pattern' => 'admin.dashboard',
                'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                'permissions' => ['admin.dashboard'],
            ],
        ],
    ],
    [
        'heading' => 'Academic Management',
        'items' => [
            [
                'label' => 'Courses & Curriculum',
                'route_name' => 'admin.courses.index',
                'active_pattern' => 'admin.courses.*',
                'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                'permissions' => ['courses.view', 'courses.manage'],
            ],
            [
                'label' => 'Categories',
                'route_name' => 'admin.categories.index',
                'active_pattern' => 'admin.categories.*',
                'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
                'permissions' => ['courses.update', 'courses.manage'],
            ],
            [
                'label' => 'Batches & Sessions',
                'route_name' => 'admin.batches.index',
                'active_pattern' => 'admin.batches.*',
                'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                'permissions' => ['batches.view', 'batches.update', 'batches.manage'],
            ],
            [
                'label' => 'Assessments & Exams',
                'route_name' => 'admin.assessments.index',
                'active_pattern' => 'admin.assessments.*',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                'permissions' => ['courses.update', 'courses.manage'],
            ],
            [
                'label' => 'Certificates',
                'route_name' => 'admin.certificates.index',
                'active_pattern' => 'admin.certificates.*',
                'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
                'permissions' => ['certificates.manage', 'courses.manage'],
            ],
            [
                'label' => 'Rooms & Materials',
                'route_name' => 'admin.facilities.index',
                'active_pattern' => 'admin.facilities.*',
                'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                'permissions' => ['courses.update', 'courses.manage'],
            ],
            [
                'label' => 'Media Library',
                'route_name' => 'admin.media.index',
                'active_pattern' => 'admin.media.*',
                'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                'permissions' => ['media.manage', 'courses.manage'],
            ],
        ],
    ],
    [
        'heading' => 'People Management',
        'items' => [
            [
                'label' => 'Students & Access',
                'route_name' => 'admin.students.index',
                'active_pattern' => 'admin.students.*',
                'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                'permissions' => ['students.view', 'students.manage'],
            ],
            [
                'label' => 'Trainers & Instructors',
                'route_name' => 'admin.trainers.index',
                'active_pattern' => 'admin.trainers.*',
                'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                'permissions' => ['instructors.view', 'instructors.manage', 'courses.manage'],
            ],
            [
                'label' => 'Staff Directory',
                'route_name' => 'admin.staff.index',
                'active_pattern' => 'admin.staff.*',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'permissions' => ['security.roles.view', 'roles.manage'],
            ],
            [
                'label' => 'Roles & Staff',
                'route_name' => 'admin.roles.index',
                'active_pattern' => 'admin.roles.*',
                'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                'permissions' => ['security.roles.view', 'security.roles.manage', 'roles.manage'],
            ],
        ],
    ],
    [
        'heading' => 'Sales & Finance',
        'items' => [
            [
                'label' => 'Orders',
                'route_name' => 'admin.orders.index',
                'active_pattern' => 'admin.orders.*',
                'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                'permissions' => ['payments.view', 'orders.manage'],
            ],
            [
                'label' => 'Payments & Offline',
                'route_name' => 'admin.finance.payments',
                'active_pattern' => 'admin.finance.payments',
                'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                'permissions' => ['payments.view', 'orders.manage'],
            ],
            [
                'label' => 'Reconciliation',
                'route_name' => 'admin.finance.reconciliation',
                'active_pattern' => 'admin.finance.reconciliation*',
                'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                'permissions' => ['payments.reconcile', 'orders.manage'],
            ],
            [
                'label' => 'Refunds',
                'route_name' => 'admin.finance.refunds',
                'active_pattern' => 'admin.finance.refunds*',
                'icon' => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
                'permissions' => ['payments.view', 'orders.manage'],
            ],
            [
                'label' => 'Financial Reports',
                'route_name' => 'admin.finance.reports',
                'active_pattern' => 'admin.finance.reports*',
                'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                'permissions' => ['reports.view', 'payments.view', 'orders.manage'],
            ],
        ],
    ],
    [
        'heading' => 'CRM & Admissions',
        'items' => [
            [
                'label' => 'CRM & Lead Pipeline',
                'route_name' => 'admin.crm.index',
                'active_pattern' => 'admin.crm.index',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'permissions' => ['crm.leads.view', 'orders.manage', 'content.manage'],
            ],
            [
                'label' => 'Admissions',
                'route_name' => 'admin.crm.admissions',
                'active_pattern' => 'admin.crm.admissions*',
                'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                'permissions' => ['crm.leads.view', 'orders.manage'],
            ],
            [
                'label' => 'Coupons & Discounts',
                'route_name' => 'admin.coupons.index',
                'active_pattern' => 'admin.coupons.*',
                'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                'permissions' => ['coupons.manage', 'orders.manage'],
            ],
            [
                'label' => 'Abandoned Carts',
                'route_name' => 'admin.abandoned-carts.index',
                'active_pattern' => 'admin.abandoned-carts.*',
                'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
                'permissions' => ['crm.leads.view', 'orders.manage'],
            ],
        ],
    ],
    [
        'heading' => 'Marketing & Growth',
        'items' => [
            [
                'label' => 'Campaigns & Referrals',
                'route_name' => 'admin.marketing.index',
                'active_pattern' => 'admin.marketing.*',
                'icon' => 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z',
                'permissions' => ['coupons.manage', 'content.manage', 'orders.manage'],
            ],
            [
                'label' => 'Coupons & Discounts',
                'route_name' => 'admin.coupons.index',
                'active_pattern' => 'admin.coupons.*',
                'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                'permissions' => ['coupons.manage', 'orders.manage'],
            ],
        ],
    ],
    [
        'heading' => 'Website & Content',
        'items' => [
            [
                'label' => 'Landing Page Builder',
                'route_name' => 'admin.landing-builder',
                'active_pattern' => 'admin.landing-builder*',
                'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z',
                'permissions' => ['content.view', 'content.manage'],
            ],
            [
                'label' => 'Pages, Blog & SEO',
                'route_name' => 'admin.pages.index',
                'active_pattern' => 'admin.pages.*',
                'icon' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
                'permissions' => ['content.view', 'content.manage'],
            ],
            [
                'label' => 'Content & Settings',
                'route_name' => 'admin.content.index',
                'active_pattern' => 'admin.content.*',
                'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                'permissions' => ['content.view', 'content.manage', 'settings.manage'],
            ],
        ],
    ],
    [
        'heading' => 'Communication & Support',
        'items' => [
            [
                'label' => 'Communications',
                'route_name' => 'admin.communications.index',
                'active_pattern' => 'admin.communications.*',
                'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                'permissions' => ['support.view', 'support.manage', 'content.manage'],
            ],
            [
                'label' => 'Support Tickets',
                'route_name' => 'admin.tickets.index',
                'active_pattern' => 'admin.tickets.*',
                'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
                'permissions' => ['support.view', 'support.manage'],
            ],
        ],
    ],
    [
        'heading' => 'Reports & System',
        'items' => [
            [
                'label' => 'Reports & Export',
                'route_name' => 'admin.reports',
                'active_pattern' => 'admin.reports*',
                'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                'permissions' => ['reports.view'],
            ],
            [
                'label' => 'Audit & Playback Logs',
                'route_name' => 'admin.logs',
                'active_pattern' => 'admin.logs',
                'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                'permissions' => ['security.audit.view', 'logs.view'],
            ],
            [
                'label' => 'Database Backups',
                'route_name' => 'admin.backups.index',
                'active_pattern' => 'admin.backups.*',
                'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4',
                'permissions' => ['backups.manage', 'logs.view'],
            ],
            [
                'label' => 'Account & Password',
                'route_name' => 'admin.account.edit',
                'active_pattern' => 'admin.account.*',
                'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                'permissions' => ['admin.dashboard'],
            ],
        ],
    ],
];
