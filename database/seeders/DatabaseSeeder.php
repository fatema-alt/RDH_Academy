<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\BatchSchedule;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseType;
use App\Models\CourseVariant;
use App\Models\Faq;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRbacAndUsers();
        $this->seedSettings();
        $this->seedCoursesAndCurriculum();
        $this->seedContent();
        $this->seedCoupons();
        $this->seedPrivateSampleAssets();
    }

    protected function seedRbacAndUsers(): void
    {
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Full platform access', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Academy Manager', 'slug' => 'academy-manager', 'description' => 'Full operational oversight across academy, students, and finance', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Academic Coordinator', 'slug' => 'academic-coordinator', 'description' => 'Coordinate courses, batches, instructors, and certificates', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Course Manager', 'slug' => 'course-manager', 'description' => 'Manage courses, curriculum, batches, and certificates', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Instructor', 'slug' => 'instructor', 'description' => 'Manage assigned courses, batches, and attendance', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Trainer', 'slug' => 'trainer', 'description' => 'Deliver assigned courses, batches, and attendance', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Admission Officer', 'slug' => 'admission-officer', 'description' => 'Manage CRM leads, enquiries, and student onboarding', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Accountant', 'slug' => 'accountant', 'description' => 'Verify payments, approve refunds, and export financial reports', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Marketing Manager', 'slug' => 'marketing-manager', 'description' => 'Manage coupons, leads, and promotional content', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Content Manager', 'slug' => 'content-manager', 'description' => 'Manage website content, landing builder, and media', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Support Executive', 'slug' => 'support-executive', 'description' => 'Handle student support tickets and access assistance', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Support Staff', 'slug' => 'support-staff', 'description' => 'Manage students, enquiries, and support tickets', 'is_staff' => true, 'is_system' => true],
            ['name' => 'HR / Staff Manager', 'slug' => 'hr-staff-manager', 'description' => 'Manage staff roles, permissions, and instructors', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Report Analyst', 'slug' => 'report-analyst', 'description' => 'View and export analytics, orders, and audit reports', 'is_staff' => true, 'is_system' => true],
            ['name' => 'Student', 'slug' => 'student', 'description' => 'Learner account', 'is_staff' => false, 'is_system' => true],
        ];

        $roleMap = [];
        foreach ($roles as $r) {
            $roleMap[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        $permissions = config('rbac.permissions', []);

        $permMap = [];
        foreach ($permissions as $p) {
            $permMap[$p['slug']] = Permission::updateOrCreate(['slug' => $p['slug']], $p);
        }

        $syncPerms = function (string $roleSlug, array $slugs) use ($roleMap, $permMap): void {
            $ids = collect($slugs)->map(fn (string $s) => $permMap[$s]->id ?? null)->filter()->values()->all();
            $roleMap[$roleSlug]->permissions()->sync($ids);
        };

        $roleMap['super-admin']->permissions()->sync(collect($permMap)->pluck('id'));

        $syncPerms('academy-manager', [
            'admin.dashboard', 'courses.view', 'courses.create', 'courses.update', 'courses.publish', 'courses.pricing.manage',
            'batches.view', 'batches.create', 'batches.update', 'instructors.view', 'instructors.manage', 'certificates.manage',
            'students.view', 'students.create', 'students.update', 'students.status.manage',
            'crm.leads.view', 'crm.leads.create', 'crm.leads.update', 'crm.leads.assign',
            'payments.view', 'payments.verify', 'payments.refund.initiate', 'payments.refund.approve', 'payments.reconcile',
            'coupons.manage', 'content.view', 'support.view', 'support.reply', 'reports.view', 'reports.export',
        ]);

        $syncPerms('academic-coordinator', [
            'admin.dashboard', 'courses.view', 'courses.create', 'courses.update', 'courses.publish',
            'batches.view', 'batches.create', 'batches.update', 'instructors.view', 'instructors.manage',
            'certificates.manage', 'students.view', 'reports.view',
        ]);

        // Legacy Course Manager preserved
        $syncPerms('course-manager', [
            'admin.dashboard', 'courses.manage', 'batches.manage', 'reports.view',
            'courses.view', 'courses.create', 'courses.update', 'courses.delete', 'courses.publish', 'courses.pricing.manage',
            'batches.view', 'batches.create', 'batches.update', 'batches.delete', 'media.manage',
            'instructors.view', 'certificates.manage', 'reports.export',
        ]);

        // Legacy Instructor & Trainer (scoped to assigned courses via CoursePolicy / BatchPolicy)
        foreach (['instructor', 'trainer'] as $trainerSlug) {
            $syncPerms($trainerSlug, [
                'admin.dashboard', 'courses.manage', 'batches.manage',
                'courses.view', 'courses.update', 'batches.view', 'batches.update', 'students.view',
            ]);
        }

        $syncPerms('admission-officer', [
            'admin.dashboard', 'crm.leads.view', 'crm.leads.create', 'crm.leads.update', 'crm.leads.assign',
            'students.view', 'students.create', 'students.update', 'payments.view',
        ]);

        $syncPerms('accountant', [
            'admin.dashboard', 'payments.view', 'payments.verify', 'payments.refund.approve', 'payments.reconcile',
            'reports.view', 'reports.export', 'coupons.manage',
        ]);

        $syncPerms('marketing-manager', [
            'admin.dashboard', 'coupons.manage', 'crm.leads.view', 'crm.leads.create', 'crm.leads.update',
            'content.view', 'reports.view',
        ]);

        $syncPerms('content-manager', [
            'admin.dashboard', 'content.view', 'content.manage', 'media.manage',
        ]);

        $syncPerms('support-executive', [
            'admin.dashboard', 'support.view', 'support.reply', 'students.view', 'students.status.manage', 'crm.leads.view',
        ]);

        // Legacy Support Staff preserved
        $syncPerms('support-staff', [
            'admin.dashboard', 'students.manage', 'support.manage', 'orders.manage',
            'students.view', 'students.update', 'students.status.manage', 'support.view', 'support.reply',
            'payments.view', 'payments.verify', 'payments.refund.initiate', 'crm.leads.view', 'crm.leads.update',
        ]);

        $syncPerms('hr-staff-manager', [
            'admin.dashboard', 'security.roles.view', 'security.roles.manage', 'instructors.view', 'instructors.manage', 'security.audit.view',
        ]);

        $syncPerms('report-analyst', [
            'admin.dashboard', 'reports.view', 'reports.export', 'payments.view', 'crm.leads.view', 'security.audit.view',
        ]);

        $roleMap['student']->permissions()->sync([]);

        $users = [
            ['name' => 'RDH Super Admin', 'email' => 'admin@rdhacademy.com', 'phone' => '01632956412', 'role' => 'super-admin'],
            ['name' => 'RDH Course Manager', 'email' => 'manager@rdhacademy.com', 'phone' => '01816692115', 'role' => 'course-manager'],
            ['name' => 'Habiba Akter (Principal Trainer)', 'email' => 'instructor@rdhacademy.com', 'phone' => '01886092117', 'role' => 'instructor'],
            ['name' => 'RDH Support Desk', 'email' => 'support@rdhacademy.com', 'phone' => '01816692115', 'role' => 'support-staff'],
            ['name' => 'Tasnim Akter (Student)', 'email' => 'student@rdhacademy.com', 'phone' => '01700000005', 'role' => 'student'],
        ];

        foreach ($users as $u) {
            $user = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'phone' => $u['phone'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                    'status' => 'active',
                    'max_concurrent_sessions' => 2,
                ]
            );
            $user->roles()->sync([$roleMap[$u['role']]->id]);
        }
    }

    protected function seedSettings(): void
    {
        $settings = [
            ['key' => 'site_name', 'value' => 'RDH Academy of Beautification', 'group' => 'general'],
            ['key' => 'site_logo', 'value' => '/images/rdh-logo.webp', 'group' => 'general'],
            ['key' => 'site_tagline', 'value' => 'Fueling the future of Digital Bangladesh — Professional Beauty, Makeup, Hair & Skincare Training', 'group' => 'general'],
            ['key' => 'primary_color', 'value' => '#0c0a09', 'group' => 'theme'],
            ['key' => 'accent_color', 'value' => '#d4af37', 'group' => 'theme'],
            ['key' => 'contact_phone', 'value' => '01816692115 | 01886092117', 'group' => 'contact'],
            ['key' => 'contact_email', 'value' => 'info@rdhacademyofbeautification.com', 'group' => 'contact'],
            ['key' => 'contact_address', 'value' => 'বাসা-২১, রোড-০২, ব্লক-ডি, মিরপুর-৬ (মেয়েদের বাংলা স্কুলের পাশে), ঢাকা-১২১৬, বাংলাদেশ', 'group' => 'contact'],
            ['key' => 'facebook_url', 'value' => 'https://www.facebook.com/rdhacademyofbeautification', 'group' => 'social'],
            ['key' => 'instagram_url', 'value' => 'https://www.facebook.com/groups/rdhacademyonlinecoursestudentshub', 'group' => 'social'],
            ['key' => 'youtube_url', 'value' => 'https://www.youtube.com/@RDHAcademyofBeautification', 'group' => 'social'],
            ['key' => 'hero_title', 'value' => '“একটি মেয়ে যখন শেখে, সে শেখায় তার পুরো পরিবারকে।”', 'group' => 'homepage'],
            ['key' => 'hero_subtitle', 'value' => 'RDH Makeover & Skin Care Salon-এর সাফল্যের ধারাবাহিকতায় ২০২০ সালে যাত্রা শুরু করে RDH Academy of Beautification। ৮০% প্র্যাকটিক্যাল ও ২০% থিওরি ভিত্তিক রেকর্ডেড, লাইভ অনলাইন এবং মিরপুর-৬ ক্যাম্পাস ট্রেনিং।', 'group' => 'homepage'],
            ['key' => 'footer_about', 'value' => 'RDH Academy of Beautification শুধু একটি বিউটি ট্রেনিং ইনস্টিটিউট নয়; এটি একটি স্বপ্নের কারখানা—যেখানে প্রতিটি শিক্ষার্থী দক্ষতা অর্জন করে আত্মবিশ্বাসী নারী উদ্যোক্তা হিসেবে গড়ে ওঠেন।', 'group' => 'footer'],
            ['key' => 'currency_symbol', 'value' => '৳', 'group' => 'commerce'],
            ['key' => 'bkash_number', 'value' => '', 'group' => 'commerce'],
            ['key' => 'nagad_number', 'value' => '01816692115', 'group' => 'commerce'],
            ['key' => 'rocket_number', 'value' => '01886092117', 'group' => 'commerce'],
            ['key' => 'max_concurrent_sessions', 'value' => '2', 'group' => 'security'],
            ['key' => 'max_registered_devices', 'value' => '2', 'group' => 'security'],
            ['key' => 'max_concurrent_playback', 'value' => '1', 'group' => 'security'],
            ['key' => 'new_device_otp_required', 'value' => '1', 'group' => 'security'],
            ['key' => 'student_device_removal_allowed', 'value' => '1', 'group' => 'security'],
            ['key' => 'ip_monitoring_enabled', 'value' => '1', 'group' => 'security'],
            ['key' => 'ip_change_notification_enabled', 'value' => '0', 'group' => 'security'],
            ['key' => 'ip_alert_threshold_24h', 'value' => '5', 'group' => 'security'],
            ['key' => 'playback_session_ttl_minutes', 'value' => '10', 'group' => 'security'],
            ['key' => 'ip_log_retention_days', 'value' => '90', 'group' => 'security'],
            ['key' => 'meta_pixel_id', 'value' => '', 'group' => 'tracking'],
            ['key' => 'ga4_id', 'value' => '', 'group' => 'tracking'],
            ['key' => 'gtm_id', 'value' => 'GTM-MPXK36F7', 'group' => 'tracking'],
            ['key' => 'tiktok_pixel_id', 'value' => '', 'group' => 'tracking'],
            ['key' => 'upgrade_alert_enabled', 'value' => '1', 'group' => 'portal'],
            ['key' => 'upgrade_alert_after_days', 'value' => '0', 'group' => 'portal'],
            ['key' => 'upgrade_alert_title', 'value' => 'Ready to Go Pro? Unlock Full RDH Certification Courses!', 'group' => 'portal'],
            ['key' => 'upgrade_alert_message', 'value' => 'You are currently on Free Session access. Upgrade to a Pro paid course to unlock full HD practical modules, downloadable guides, and your verifiable RDH certificate.', 'group' => 'portal'],
            ['key' => 'upgrade_alert_coupon', 'value' => 'RDH10', 'group' => 'portal'],
        ];

        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], $s);
        }
    }

    protected function seedCoursesAndCurriculum(): void
    {
        $types = [
            ['name' => 'Recorded Online Courses', 'slug' => 'recorded-online', 'description' => 'Self-paced HD recorded video classes with protected streaming and certificates.'],
            ['name' => 'Live Online Courses', 'slug' => 'live-online', 'description' => 'Interactive live online cohorts with direct trainer feedback.'],
            ['name' => 'Offline/Classroom Training', 'slug' => 'offline-classroom', 'description' => '80% practical hands-on training at our Mirpur-6, Dhaka campus.'],
            ['name' => 'Beauty Services/Packages', 'slug' => 'beauty-services', 'description' => 'Signature RDH Makeover & Skin Care Salon services and bridal packages.'],
        ];

        $typeMap = [];
        foreach ($types as $t) {
            $typeMap[$t['slug']] = CourseType::updateOrCreate(['slug' => $t['slug']], $t);
        }

        $categories = [
            ['name' => 'Online', 'slug' => 'online', 'description' => 'Online Beautification Course with live support.', 'icon' => 'sparkles', 'sort_order' => 1],
            ['name' => 'Offline', 'slug' => 'offline', 'description' => 'Hands-on classroom training at our Mirpur-6, Dhaka campus.', 'icon' => 'briefcase', 'sort_order' => 2],
            ['name' => 'Recorded', 'slug' => 'recorded', 'description' => 'Self-paced HD recorded masterclasses & skill tutorials.', 'icon' => 'star', 'sort_order' => 3],
        ];

        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['slug']] = Category::updateOrCreate(['slug' => $c['slug']], array_merge($c, ['is_active' => true]));
        }
        Category::whereNotIn('slug', ['online', 'offline', 'recorded'])->update(['is_active' => false]);

        $instructorUser = User::where('email', 'instructor@rdhacademy.com')->first();

        $founder = Instructor::updateOrCreate(
            ['slug' => 'habiba-akter'],
            [
                'user_id' => $instructorUser?->id,
                'name' => 'হাবিবা আক্তার (Habiba Akter)',
                'title' => 'প্রতিষ্ঠাতা ও প্রধান প্রশিক্ষক | Founder & Principal Trainer',
                'bio' => '“আমি নিজেও একসময় শুধু স্বপ্ন দেখতাম। ছোট্ট একটি সেলুন দিয়ে যাত্রা শুরু করেছিলাম। আজ RDH Makeover ঢাকার অন্যতম পরিচিত নাম। এই পথচলায় আমি বুঝেছি—শুধু সুযোগের অভাবে অনেক মেয়ে পিছিয়ে থাকে। তাদের জন্যই RDH Academy।” হাবিবা আক্তারের ১২+ বছরের অভিজ্ঞতা বিউটি ইন্ডাস্ট্রিতে।',
                'experience_years' => 12,
                'achievements' => [
                    'Founder of RDH Makeover & Skin Care Salon and RDH Academy of Beautification (Est. 2020)',
                    '12+ Years of Beauty Industry & Salon Entrepreneurship Experience',
                    '80% Practical & 20% Theory Career-Focused Curriculum Author',
                ],
                'is_founder' => true,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $wpDataPath = database_path('seeders/data/wordpress_rdh.json');
        $wpData = file_exists($wpDataPath) ? json_decode(file_get_contents($wpDataPath), true) : ['courses' => [], 'posts' => []];

        // Authentic pricing & metadata mapping for the 14 real RDH WordPress courses
        // Online -> Online Beautification Course; Offline -> Offline Beautification Course; Rest -> Recorded
        $courseMeta = [
            'online-beautification-course' => ['cat' => 'online', 'type' => 'live-online', 'regular' => 6500, 'sale' => 4500, 'duration' => 'Online Live & Recorded', 'featured' => true],
            'professional-beautification-course-1-month' => ['cat' => 'offline', 'type' => 'offline-classroom', 'regular' => 25000, 'sale' => 22000, 'duration' => '1 Month (80% Practical)', 'featured' => true],
            'professional-hair-mastery-course-by-rdh-4-in-1' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 8000, 'sale' => 5500, 'duration' => '4-in-1 Mastery', 'featured' => true],
            'nanoplastia-hair-treatment-master-class-recorded-course' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 3500, 'sale' => 2500, 'duration' => 'Recorded Masterclass', 'featured' => true],
            'professional-makeup' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 25000, 'sale' => 15000, 'duration' => 'Complete Makeup Module', 'featured' => true],
            'hair-style' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 4500, 'sale' => 3000, 'duration' => 'Recorded Training', 'featured' => true],
            'hair-cut' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 4500, 'sale' => 3000, 'duration' => 'Recorded Training', 'featured' => false],
            'hair-colour' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 5000, 'sale' => 3500, 'duration' => 'Recorded Training', 'featured' => false],
            'oil-massage-hair-treatment-wash-dry' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 2500, 'sale' => 1800, 'duration' => 'Recorded Training', 'featured' => false],
            'hydra-facial' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 5000, 'sale' => 3500, 'duration' => 'Advanced Skin Care', 'featured' => false],
            'facial-fair-polish' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 3500, 'sale' => 2500, 'duration' => 'Recorded Training', 'featured' => false],
            'manicure-pedicure' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 2500, 'sale' => 1800, 'duration' => 'Recorded Training', 'featured' => false],
            'threading-piercing' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 2000, 'sale' => 1500, 'duration' => 'Recorded Training', 'featured' => false],
            'saree-draping' => ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 2000, 'sale' => 1500, 'duration' => 'Recorded Training', 'featured' => false],
        ];

        $sort = 1;
        foreach ($wpData['courses'] as $wc) {
            $meta = $courseMeta[$wc['slug']] ?? ['cat' => 'recorded', 'type' => 'recorded-online', 'regular' => 5000, 'sale' => 3500, 'duration' => 'Self-Paced', 'featured' => false];

            $course = Course::updateOrCreate(
                ['slug' => $wc['slug']],
                [
                    'title' => $wc['title'],
                    'category_id' => $catMap[$meta['cat']]->id,
                    'course_type_id' => $typeMap[$meta['type']]->id,
                    'instructor_id' => $founder->id,
                    'short_description' => $wc['excerpt'],
                    'description' => $wc['description'],
                    'learning_outcomes' => [
                        '৮০% প্র্যাকটিক্যাল ও ২০% থিওরি ভিত্তিক প্রশিক্ষণ',
                        'লাইভ/রিয়েল ক্লায়েন্ট হ্যান্ডলিং ও প্রফেশনাল টেকনিক',
                        'কোর্স শেষে ভেরিফায়েবল সার্টিফিকেট',
                        'RDH Online Course Students Hub সাপোর্ট',
                    ],
                    'target_audience' => [
                        'ন্যূনতম এসএসসি পাস ও বয়স ১৬ বছর বা তার বেশি',
                        'নিজের পায়ে দাঁড়াতে আগ্রহী নারী উদ্যোক্তা',
                        'বিউটি পার্লার বা ফ্রিল্যান্সিং ক্যারিয়ার গড়তে আগ্রহী',
                    ],
                    'faqs' => [
                        ['q' => 'কোর্স শেষে কি সার্টিফিকেট পাওয়া যাবে?', 'a' => 'হ্যাঁ, কোর্সের সব লেসন সম্পন্ন করলে ইউনিক সার্টিফিকেট আইডিসহ ভেরিফায়েবল সার্টিফিকেট প্রদান করা হয়।'],
                        ['q' => 'ভর্তি ও কিস্তির সুবিধা আছে কি?', 'a' => 'হ্যাঁ, অফলাইন কোর্সে মাসিক কিস্তিতে পেমেন্ট এবং অনলাইন কোর্সে তাৎক্ষণিক পেমেন্ট ভেরিফিকেশনের সুবিধা রয়েছে।'],
                    ],
                    'duration' => $meta['duration'],
                    'level' => 'Beginner to Pro',
                    'delivery_format' => $meta['type'] === 'offline-classroom' ? 'মিরপুর-৬, ঢাকা ক্যাম্পাস (Offline)' : 'Protected HD Recorded Video + Support',
                    'regular_price' => $meta['regular'],
                    'sale_price' => $meta['sale'],
                    'access_duration_days' => 365,
                    'is_featured' => $meta['featured'],
                    'status' => 'published',
                    'meta_title' => $wc['title'] . ' | RDH Academy of Beautification',
                    'meta_description' => mb_substr($wc['excerpt'], 0, 155),
                    'sort_order' => $sort++,
                ]
            );

            if ($meta['type'] === 'offline-classroom') {
                $batch = Batch::updateOrCreate(
                    ['course_id' => $course->id, 'name' => 'মিরপুর-৬ ক্যাম্পাস ব্যাচ (আগামী সেশন)'],
                    [
                        'start_date' => now()->addDays(10),
                        'end_date' => now()->addDays(40),
                        'seat_limit' => 20,
                        'venue' => 'বাসা-২১, রোড-০২, ব্লক-ডি, মিরপুর-৬, ঢাকা-১২১৬',
                        'status' => 'upcoming',
                    ]
                );
                BatchSchedule::updateOrCreate(
                    ['batch_id' => $batch->id, 'day_of_week' => 'Saturday'],
                    ['start_time' => '11:00', 'end_time' => '14:00', 'topic' => 'Practical Studio Class']
                );
            }
        }

        // Also seed a featured Beauty Service Package (for the 4th CourseType)
        $serviceCourse = Course::updateOrCreate(
            ['slug' => 'rdh-makeover-signature-bridal-package'],
            [
                'title' => 'RDH Makeover Signature Bridal & Skin Prep Package',
                'category_id' => $catMap['recorded']->id,
                'course_type_id' => $typeMap['beauty-services']->id,
                'instructor_id' => $founder->id,
                'short_description' => 'RDH Makeover & Skin Care Salon-এর সিগনেচার ব্রাইডাল মেকওভার ও স্কিন প্রিপারেশন প্যাকেজ।',
                'description' => 'হাবিবা আক্তার ও RDH সিনিয়র আর্টিস্টদের তত্ত্বাবধানে ব্রাইডাল মেকআপ, হেয়ার স্টাইলিং, শাড়ি ড্রেপিং এবং প্রি-ব্রাইডাল স্কিন কেয়ার সার্ভিস।',
                'duration' => '1 Session + Consultation',
                'level' => 'Service Package',
                'delivery_format' => 'RDH Makeover Studio, Mirpur-6, Dhaka',
                'regular_price' => 18000,
                'sale_price' => 15000,
                'access_duration_days' => 90,
                'is_featured' => true,
                'status' => 'published',
                'sort_order' => 99,
            ]
        );
        CourseVariant::updateOrCreate(
            ['course_id' => $serviceCourse->id, 'name' => 'Holud / Party Makeover'],
            ['price' => 10000, 'sale_price' => 8500, 'sort_order' => 1]
        );
        CourseVariant::updateOrCreate(
            ['course_id' => $serviceCourse->id, 'name' => 'Signature Bridal Makeover'],
            ['price' => 18000, 'sale_price' => 15000, 'sort_order' => 2]
        );

        // Seed Dedicated Free Session Course & Upcoming Batch
        $freeSession = Course::updateOrCreate(
            ['slug' => 'free-beautification-career-session'],
            [
                'title' => 'Free Beautification & Career Orientation Session',
                'category_id' => $catMap['recorded']->id,
                'course_type_id' => $typeMap['live-online']->id,
                'instructor_id' => $founder->id,
                'short_description' => 'হাবিবা আক্তারের সাথে সম্পূর্ণ ফ্রি বিউটিফিকেশন ও ক্যারিয়ার গাইডলাইন সেশন—মেকআপ, হেয়ার, স্কিন কেয়ার ও পার্লার বিজনেস রোডম্যাপ।',
                'description' => "RDH Academy of Beautification-এর এই বিশেষ ফ্রি সেশনে আপনি সরাসরি জানতে পারবেন কীভাবে শূন্য থেকে একজন দক্ষ বিউটি প্রফেশনাল বা সফল পার্লার উদ্যোক্তা হিসেবে ক্যারিয়ার শুরু করবেন।\n\nসেশনে থাকছে লাইভ ডেমো, ৮০% প্র্যাকটিক্যাল কারিকুলামের পরিচিতি, এবং আপনার প্রশ্নের সরাসরি উত্তর।",
                'learning_outcomes' => [
                    'বিউটি ও মেকআপ ইন্ডাস্ট্রিতে ক্যারিয়ার ও আয়ের বাস্তবসম্মত রোডম্যাপ',
                    'হাইজিন, স্কিন প্রেপ ও প্রফেশনাল টুলস পরিচিতি',
                    'কম পুঁজিতে হোম-স্টুডিও বা বিউটি পার্লার শুরু করার কৌশল',
                    'RDH Academy-এর কোর্স, ইন্টার্নশিপ ও সার্টিফিকেশন গাইডলাইন',
                ],
                'target_audience' => [
                    'বিউটি ও মেকআপ শেখায় আগ্রহী নতুন শিক্ষার্থী',
                    'ঘরে বসে স্বাবলম্বী হতে চাওয়া নারী উদ্যোক্তা',
                    'প্রফেশনাল সার্টিফিকেশন খুঁজছেন এমন বিউটিশিয়ান',
                ],
                'duration' => '1 Hour Live Session',
                'level' => 'Beginner Friendly (Free)',
                'delivery_format' => 'Live Online + Mirpur-6 Studio Orientation',
                'regular_price' => 0,
                'sale_price' => 0,
                'access_duration_days' => 30,
                'is_featured' => false,
                'status' => 'published',
                'meta_title' => 'Book Your Free Session Seat | RDH Academy of Beautification',
                'meta_description' => 'Register for RDH Academy Free Beautification & Career Orientation Session.',
                'sort_order' => 0,
            ]
        );

        $freeMod = CourseModule::updateOrCreate(
            ['course_id' => $freeSession->id, 'title' => 'Free Orientation Session & Replay'],
            ['sort_order' => 1]
        );
        Lesson::updateOrCreate(
            ['course_id' => $freeSession->id, 'slug' => 'free-session-welcome-orientation'],
            [
                'course_module_id' => $freeMod->id,
                'title' => 'Welcome & Free Session Orientation Guide',
                'description' => 'Session preparation guide and career roadmap overview.',
                'video_provider' => 'local_private',
                'video_path' => 'videos/sample-lesson.mp4',
                'duration_seconds' => 300,
                'is_preview' => true,
                'sort_order' => 1,
            ]
        );
        Batch::updateOrCreate(
            ['course_id' => $freeSession->id, 'name' => 'Free Career Session — Upcoming Batch'],
            [
                'start_date' => now()->addDays(3),
                'end_date' => now()->addDays(3),
                'seat_limit' => 200,
                'venue' => 'Live Online (Zoom) & Mirpur-6 Studio',
                'meeting_link' => 'https://meet.rdhacademy.com/free-session',
                'status' => 'upcoming',
            ]
        );
    }

    protected function seedContent(): void
    {
        Testimonial::updateOrCreate(
            ['student_name' => 'মালিহা চৌধুরী (Maliha Chowdhury)'],
            ['course_title' => 'Professional Beautification Course (1 Month)', 'rating' => 5, 'quote' => 'হাবিবা আপুর হাতে-কলমে শেখানোর পদ্ধতি অসাধারণ। মিরপুর-৬ ক্যাম্পাস থেকে কোর্স শেষ করে আমি এখন নিজের হোম-স্টুডিও পরিচালনা করছি।', 'sort_order' => 1]
        );
        Testimonial::updateOrCreate(
            ['student_name' => 'নুসরাত জাহান (Nusrat Jahan)'],
            ['course_title' => 'Professional Hair Mastery Course by RDH 4 in 1', 'rating' => 5, 'quote' => 'অনলাইন কোর্স হলেও প্রতিটি স্টেপ এত পরিষ্কারভাবে দেখানো হয়েছে যে হেয়ার রিবন্ডিং ও ন্যানোপ্লাস্টিয়া এখন আত্মবিশ্বাসের সাথে করতে পারি।', 'sort_order' => 2]
        );
        Testimonial::updateOrCreate(
            ['student_name' => 'সাদিয়া আফরিন (Sadia Afrin)'],
            ['course_title' => 'Online Beautification Course', 'rating' => 5, 'quote' => 'ঘরে বসেই প্রফেশনাল বিউটি পার্লারের সব কাজ শিখতে পেরেছি। RDH স্টুডেন্টস হাব গ্রুপ থেকে সবসময় সাপোর্ট পাই।', 'sort_order' => 3]
        );

        $faqs = [
            ['question' => 'কোর্সে ভর্তির যোগ্যতা কী?', 'answer' => 'ন্যূনতম এসএসসি পাস, সংশ্লিষ্ট বিষয়ে আগ্রহ এবং বয়স ১৬ বছর বা তার বেশি হতে হবে।', 'category' => 'Admission', 'sort_order' => 1],
            ['question' => 'ক্লাস কীভাবে হয়—থিওরি নাকি প্র্যাকটিক্যাল?', 'answer' => 'আমাদের কারিকুলাম ৮০% প্র্যাকটিক্যাল ও ২০% থিওরি ফর্মুলায় তৈরি, যাতে শিক্ষার্থীরা সরাসরি হাতে-কলমে দক্ষতা অর্জন করতে পারেন।', 'category' => 'Training', 'sort_order' => 2],
            ['question' => 'অনলাইন পেমেন্টের পর কোর্স কীভাবে আনলক হয়?', 'answer' => 'সার্ভার-সাইড পেমেন্ট ভেরিফিকেশনের সাথে সাথেই আপনার স্টুডেন্ট পোর্টালে কোর্স আনলক হয়ে যাবে। ম্যানুয়াল ব্যাংক/বিকাশ পেমেন্ট অ্যাডমিন ভেরিফিকেশনের পর আনলক হয়।', 'category' => 'Payments', 'sort_order' => 3],
            ['question' => 'একটি অ্যাকাউন্ট কয়টি ডিভাইসে ব্যবহার করা যাবে?', 'answer' => 'কনটেন্ট নিরাপত্তার জন্য প্রতিটি অ্যাকাউন্টে সর্বোচ্চ ২টি ডিভাইস সেশন অনুমোদিত এবং ভিডিওতে ডায়নামিক ওয়াটারমার্ক থাকে।', 'category' => 'Security', 'sort_order' => 4],
        ];
        foreach ($faqs as $f) {
            Faq::updateOrCreate(['question' => $f['question']], $f);
        }

        $wpDataPath = database_path('seeders/data/wordpress_rdh.json');
        $wpData = file_exists($wpDataPath) ? json_decode(file_get_contents($wpDataPath), true) : ['posts' => []];

        foreach ($wpData['posts'] as $wpPost) {
            Post::updateOrCreate(
                ['slug' => $wpPost['slug']],
                [
                    'title' => $wpPost['title'],
                    'category_name' => 'Beautification & Career',
                    'author_name' => 'হাবিবা আক্তার (RDH Editorial)',
                    'excerpt' => $wpPost['excerpt'] ?: mb_substr($wpPost['content'], 0, 160) . '...',
                    'content' => $wpPost['content'],
                    'meta_title' => $wpPost['title'] . ' | RDH Academy',
                    'meta_description' => mb_substr($wpPost['excerpt'] ?: $wpPost['content'], 0, 155),
                    'is_published' => true,
                    'published_at' => $wpPost['published_at'],
                ]
            );
        }

        Page::updateOrCreate(
            ['slug' => 'terms-and-content-policy'],
            [
                'title' => 'Terms of Service & Content Protection Policy',
                'content' => "RDH Academy of Beautification-এর পেইড কোর্সে এনরোল করার মাধ্যমে আপনি শুধুমাত্র ব্যক্তিগত শিক্ষার জন্য ভিডিও দেখার সম্মতি দিচ্ছেন। লগইন শেয়ার করা, ভিডিও ডাউনলোড বা পুনঃবিতরণ করা সম্পূর্ণ নিষিদ্ধ এবং এতে রিফান্ড ছাড়াই অ্যাক্সেস বাতিল করা হবে।\n\nগুরুত্বপূর্ণ তথ্য: RDH Academy স্বল্পমেয়াদী সাইনড স্ট্রিমিং, ডায়নামিক লার্নার ওয়াটারমার্ক এবং ডিভাইস লিমিট ব্যবহার করে, তবে কোনো ওয়েবসাইটই স্ক্রিন রেকর্ডিং ১০০% অসম্ভব বলে দাবি করতে পারে না; লিক হওয়া কপি ওয়াটারমার্ক ও অডিট লগের মাধ্যমে শনাক্ত করা হয়।",
                'is_published' => true,
            ]
        );
    }

    protected function seedCoupons(): void
    {
        Coupon::updateOrCreate(
            ['code' => 'RDH10'],
            ['type' => 'percentage', 'value' => 10, 'min_order_amount' => 1000, 'max_uses' => 500, 'is_active' => true]
        );
        Coupon::updateOrCreate(
            ['code' => 'BRIDAL500'],
            ['type' => 'fixed', 'value' => 500, 'min_order_amount' => 3000, 'max_uses' => 200, 'is_active' => true]
        );
    }

    protected function seedPrivateSampleAssets(): void
    {
        Storage::disk('local')->makeDirectory('videos');
        Storage::disk('local')->makeDirectory('resources');

        if (!Storage::disk('local')->exists('resources/bridal-checklist.txt')) {
            Storage::disk('local')->put(
                'resources/bridal-checklist.txt',
                "RDH ACADEMY OF BEAUTIFICATION - COURSE CHECKLIST & HYGIENE GUIDE\n"
                . "===================================================================\n"
                . "Campus: House 21, Road 02, Block D, Mirpur-6, Dhaka-1216\n"
                . "Hotline: 01816692115 | 01886092117\n"
            );
        }

        if (!Storage::disk('local')->exists('videos/sample-lesson.mp4')) {
            $minimalMp4 = hex2bin(
                '00000018667479706d703432000000006d70343269736f6d'
                . '000000086d646174'
            );
            Storage::disk('local')->put('videos/sample-lesson.mp4', $minimalMp4);
        }
    }
}
