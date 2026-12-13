<?php

namespace App\Services;

use App\Models\Setting;

class LandingPageBuilderService
{
    public const SETTING_KEY = 'free_session_builder';

    public function availablePages(): array
    {
        return [
            'home' => [
                'label' => 'Home Page',
                'route' => 'home',
                'url' => '/',
                'setting_key' => 'page_builder_home',
            ],
            'about' => [
                'label' => 'About & Trainers',
                'route' => 'about',
                'url' => '/about',
                'setting_key' => 'page_builder_about',
            ],
            'courses' => [
                'label' => 'Course Catalogue',
                'route' => 'courses.index',
                'url' => '/courses',
                'setting_key' => 'page_builder_courses',
            ],
            'free-session' => [
                'label' => 'Free Session',
                'route' => 'free-session.show',
                'url' => '/free-session',
                'setting_key' => self::SETTING_KEY,
            ],
            'contact' => [
                'label' => 'Contact & Admissions',
                'route' => 'contact',
                'url' => '/contact',
                'setting_key' => 'page_builder_contact',
            ],
            'blog' => [
                'label' => 'Beauty Journal',
                'route' => 'blog.index',
                'url' => '/blog',
                'setting_key' => 'page_builder_blog',
            ],
            'verify' => [
                'label' => 'Verify Certificate',
                'route' => 'certificates.verify',
                'url' => '/certificates/verify',
                'setting_key' => 'page_builder_verify',
            ],
        ];
    }

    public function normalizePage(string $page): string
    {
        $pages = $this->availablePages();
        return array_key_exists($page, $pages) ? $page : 'home';
    }

    public function defaultSectionsForPage(string $page): array
    {
        $page = $this->normalizePage($page);

        return match ($page) {
            'home' => $this->homeDefaultSections(),
            'about' => $this->aboutDefaultSections(),
            'courses' => $this->coursesDefaultSections(),
            'contact' => $this->contactDefaultSections(),
            'blog' => $this->blogDefaultSections(),
            'verify' => $this->verifyDefaultSections(),
            default => $this->defaultSections(),
        };
    }

    public function getSectionsForPage(string $page): array
    {
        $page = $this->normalizePage($page);
        $pages = $this->availablePages();
        $key = $pages[$page]['setting_key'];
        $defaults = $this->defaultSectionsForPage($page);

        $raw = Setting::getValue($key);
        if (!$raw) {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $defaultsById = collect($defaults)->keyBy('id');
        $merged = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || empty($item['type'])) {
                continue;
            }
            $id = $item['id'] ?? null;
            if ($id && $defaultsById->has($id)) {
                $merged[] = array_merge($defaultsById->get($id), $item);
            } else {
                // Custom added section (or duplicated section)
                $merged[] = $item;
            }
        }

        return $merged;
    }

    public function saveSectionsForPage(string $page, array $sections): void
    {
        $page = $this->normalizePage($page);
        $key = $this->availablePages()[$page]['setting_key'];
        Setting::setValue($key, json_encode(array_values($sections), JSON_UNESCAPED_UNICODE), 'landing_builder');
    }

    public function resetPageToDefault(string $page): void
    {
        $page = $this->normalizePage($page);
        $key = $this->availablePages()[$page]['setting_key'];
        Setting::setValue($key, null, 'landing_builder');
    }

    public function homeDefaultSections(): array
    {
        return [
            [
                'id' => 'home_hero',
                'type' => 'home_hero',
                'label' => 'Hero Banner',
                'enabled' => true,
                'heading' => 'RDH ACADEMY',
                'subtitle' => 'Where talent becomes a timeless craft',
                'tagline' => 'Makeup · Hair · Bridal · Mirpur, Dhaka',
                'image' => '/images/hero-salon.jpg',
                'primary_cta_text' => 'View Courses',
                'primary_cta_url' => '#courses',
                'secondary_cta_text' => 'Free Session',
                'secondary_cta_url' => '/free-session',
            ],
            [
                'id' => 'home_trust_cards',
                'type' => 'home_trust_cards',
                'label' => 'Floating Trust Cards (4 Items)',
                'enabled' => true,
                'card1_value' => '10,000+',
                'card1_label' => 'Salon Clients',
                'card1_sub' => 'real salon experience',
                'card2_value' => '5,000+',
                'card2_label' => 'Learners',
                'card2_sub' => 'across Bangladesh',
                'card3_value' => '80%',
                'card3_label' => 'Practical',
                'card3_sub' => 'hands-on in our studio',
                'card4_value' => 'Verified',
                'card4_label' => 'Certificate',
                'card4_sub' => 'check it online',
            ],
            [
                'id' => 'home_courses',
                'type' => 'home_courses',
                'label' => 'Featured Courses & Category Filter',
                'enabled' => true,
                'heading' => 'Find your perfect course',
                'subtitle' => 'Recorded masterclasses, live cohorts and studio diplomas for every stage.',
                'cta_text' => 'View All Courses →',
            ],
            [
                'id' => 'home_arches',
                'type' => 'home_arches',
                'label' => 'Learning Formats (3 Arches)',
                'enabled' => true,
                'heading' => 'Learn the way that suits you',
                'recorded_image' => '/images/learn-recorded.jpg',
                'offline_image' => '/images/learn-offline.jpg',
                'live_image' => '/images/learn-live.jpg',
            ],
            [
                'id' => 'home_split_banners',
                'type' => 'home_split_banners',
                'label' => 'Editorial Split Banners',
                'enabled' => true,
                'left_heading' => 'Crafted for life’s special moments',
                'left_text' => 'Hands-on studio training, 80% practical sessions, ending with a verified certificate you can show clients.',
                'left_cta' => 'Explore Studio Courses',
                'left_url' => '/courses?category=offline',
                'right_heading' => 'Begin today from ৳2,500',
                'right_text' => 'Recorded masterclasses you can replay whenever you like, on your own schedule.',
                'right_cta' => 'Shop Masterclasses',
                'right_url' => '/courses?category=recorded',
            ],
            [
                'id' => 'home_founder',
                'type' => 'home_founder',
                'label' => 'Founder Profile (Umma Habiba)',
                'enabled' => true,
                'eyebrow' => 'RDH Faculty',
                'name' => 'Umma Habiba',
                'quote' => 'She mentors, inspires, and shows you how.',
                'seal_text' => 'Business Excellence Awards 2025',
                'image' => '/images/founder-award-2025.webp',
                'bullets' => [
                    'Founder & Lead Trainer, RDH Academy of Beautification',
                    'Worked with 10,000+ salon clients',
                    'Trained 5,000+ learners across Bangladesh',
                    'Specialist in hair rebonding, hair spa, damage treatment & client consultation',
                ],
                'cta_text' => 'Meet Our Trainers',
            ],
            [
                'id' => 'home_stories',
                'type' => 'home_stories',
                'label' => 'Student Stories Carousel',
                'enabled' => true,
                'heading' => 'Student stories',
            ],
            [
                'id' => 'home_faq_contact',
                'type' => 'home_faq_contact',
                'label' => 'FAQ & Admissions Contact Card',
                'enabled' => true,
                'faq_heading' => 'Frequently asked questions',
                'card_heading' => 'Ready to start your beauty career?',
                'card_subtitle' => 'Ask about batches, online access or bridal services.',
            ],
        ];
    }

    public function aboutDefaultSections(): array
    {
        return [
            [
                'id' => 'about_hero',
                'type' => 'about_hero',
                'label' => 'Story Hero',
                'enabled' => true,
                'eyebrow' => 'আমাদের কথা • Our Story',
                'heading' => '“একটি মেয়ে যখন শেখে, সে শেখায় তার পুরো পরিবারকে।”',
                'body' => 'এই বিশ্বাস থেকেই যাত্রা শুরু RDH Academy of Beautification-এর। RDH Makeover & Skin Care Salon-এর সাফল্যের ধারাবাহিকতায় ২০২০ সালে যাত্রা শুরু করে আমাদের একাডেমি। আমরা শুধু একটি বিউটি ট্রেনিং ইনস্টিটিউট নই; আমরা একটি স্বপ্নের কারখানা—যেখানে প্রতিটি শিক্ষার্থী শেখে, গড়ে ওঠে এবং হয়ে ওঠে আত্মবিশ্বাসী একজন নারী উদ্যোক্তা।',
            ],
            [
                'id' => 'about_pillars',
                'type' => 'about_pillars',
                'label' => 'Three Pillars Grid',
                'enabled' => true,
                'p1_eyebrow' => '১. Quality Education',
                'p1_title' => 'আন্তর্জাতিক মানের শিক্ষা',
                'p1_body' => 'আমাদের প্রতিটি কোর্স ডিজাইন করা হয়েছে আন্তর্জাতিক মান বজায় রেখে, যেখানে শিক্ষার্থীরা সর্বাধুনিক টেকনিক ও ট্রেন্ড শেখেন।',
                'p2_eyebrow' => '২. Practical Exposure',
                'p2_title' => '৮০% প্র্যাকটিক্যাল ও ২০% থিওরি',
                'p2_body' => 'শুধু থিওরি নয়, লাইভ মডেল নিয়ে প্র্যাকটিস এবং রিয়েল ক্লায়েন্ট হ্যান্ডলিং-এর মাধ্যমে হাতে-কলমে শেখানো হয়।',
                'p3_eyebrow' => '৩. Women Empowerment',
                'p3_title' => 'নারীদের স্বাবলম্বী করা',
                'p3_body' => 'আমাদের লক্ষ্য—প্রতিটি নারী যেন দক্ষতা অর্জন করে নিজের পায়ে দাঁড়াতে পারেন এবং পরিবারে আর্থিকভাবে অবদান রাখতে পারেন।',
            ],
            [
                'id' => 'about_faculty',
                'type' => 'about_faculty',
                'label' => 'Founder & Faculty Grid',
                'enabled' => true,
                'heading' => 'প্রতিষ্ঠাতা ও প্রশিক্ষক • Founder & Faculty',
            ],
            [
                'id' => 'about_admissions',
                'type' => 'about_admissions',
                'label' => 'Admissions & Campus Box',
                'enabled' => true,
                'heading' => 'ভর্তি প্রক্রিয়া ও যোগ্যতা',
                'bullets' => [
                    'ন্যূনতম এসএসসি পাস ও বয়স ১৬ বছর বা তার বেশি',
                    'ফ্রি কাউন্সেলিং সেশন ও মাসিক কিস্তিতে পেমেন্টের সুবিধা',
                    'সকাল ১০টা – রাত ৮টা (শুক্রবার বন্ধ)',
                ],
                'campus_label' => 'প্রধান কার্যালয় (Mirpur-6 Campus)',
            ],
        ];
    }

    public function coursesDefaultSections(): array
    {
        return [
            [
                'id' => 'courses_hero',
                'type' => 'page_hero',
                'label' => 'Catalogue Header Banner',
                'enabled' => true,
                'eyebrow' => 'Academy Catalogue',
                'heading' => 'Course & Service Catalogue',
                'subtitle' => 'Browse all courses or filter by Online, Offline, or Recorded category.',
            ],
            [
                'id' => 'courses_catalogue',
                'type' => 'courses_catalogue',
                'label' => 'Course Filters & Grid',
                'enabled' => true,
            ],
        ];
    }

    public function contactDefaultSections(): array
    {
        return [
            [
                'id' => 'contact_hero',
                'type' => 'page_hero',
                'label' => 'Contact Header Banner',
                'enabled' => true,
                'eyebrow' => 'Admissions Desk',
                'heading' => 'Contact RDH Academy',
                'subtitle' => 'Questions about admissions, upcoming studio batches, or bridal packages? Send us an enquiry.',
            ],
            [
                'id' => 'contact_form_section',
                'type' => 'contact_form_section',
                'label' => 'Studio Info & Enquiry Form',
                'enabled' => true,
                'card_heading' => 'Mirpur-6 Studio',
            ],
        ];
    }

    public function blogDefaultSections(): array
    {
        return [
            [
                'id' => 'blog_hero',
                'type' => 'page_hero',
                'label' => 'Journal Header Banner',
                'enabled' => true,
                'eyebrow' => 'Editorial',
                'heading' => 'RDH Beauty Journal',
                'subtitle' => 'Skincare science, bridal artistry guides, and academy updates.',
            ],
            [
                'id' => 'blog_grid',
                'type' => 'blog_grid',
                'label' => 'Articles & Category Filter',
                'enabled' => true,
            ],
        ];
    }

    public function verifyDefaultSections(): array
    {
        return [
            [
                'id' => 'verify_card',
                'type' => 'verify_card',
                'label' => 'Certificate Verification Form',
                'enabled' => true,
                'eyebrow' => 'Official Registry',
                'heading' => 'Verify RDH Certificate',
                'subtitle' => 'Enter a unique RDH Certificate ID (e.g. RDH-2026-XXXXXX) to verify authenticity.',
            ],
        ];
    }

    public function defaultSections(): array
    {
        return [
            [
                'id' => 'hero',
                'type' => 'hero',
                'label' => 'Hero Banner & Booking Form',
                'enabled' => true,
                'badge' => '১০০% ফ্রি ওরিয়েন্টেশন সেশন • আসন সংখ্যা সীমিত',
                'heading' => 'Free Beautification & Career Orientation Session',
                'subtitle' => 'হাবিবা আক্তারের সাথে সম্পূর্ণ ফ্রি বিউটিফিকেশন ও ক্যারিয়ার গাইডলাইন সেশন—মেকআপ, হেয়ার, স্কিন কেয়ার ও পার্লার বিজনেস রোডম্যাপ।',
                'cta_text' => 'Book Your Free Session Seat ↓',
                'form_badge' => 'Instant Seat Confirmation',
                'form_title' => 'ফ্রি সেশনে আপনার সিট বুক করুন',
                'form_subtitle' => 'ফর্মটি পূরণ করলে আপনার ওয়েবসাইট অ্যাকাউন্ট স্বয়ংক্রিয়ভাবে তৈরি হবে এবং সেশনটি আপনার ড্যাশবোর্ডে যুক্ত হয়ে যাবে।',
                'submit_text' => 'Book Your Free Session Seat',
                'bg_style' => 'obsidian_gold',
            ],
            [
                'id' => 'founder_intro',
                'type' => 'founder_intro',
                'label' => 'Founder Introduction (Umma Habiba)',
                'enabled' => true,
                'section_heading' => 'Meet Your Instructor',
                'name' => 'Umma Habiba',
                'role' => 'Founder & Lead Trainer, RDH Academy of Beautification',
                'bio' => 'With years of hands-on salon experience, Umma Habiba has helped hundreds of beauticians take their careers to the next level through practical, industry-focused training.',
                'bullets' => [
                    'Worked with 10000+ salon clients',
                    'Trained 5000+ learners across Bangladesh',
                    'Specialized in Hair Rebonding, Hair Spa, Damage Treatment, and Client Consultation',
                ],
                'quote' => '“She doesn\'t just teach techniques — She mentors, inspires, and shows how to confidently apply skills in real client scenarios.”',
                'closing_1' => 'Her training is deeply rooted in real-world experience and passion for uplifting the beauty community.',
                'closing_2' => 'Through RDH Academy of Beautification, she continues to build a new generation of skilled, confident, and successful beauty professionals.',
                'image' => '/images/founder-award-2025.webp',
                'image_position' => 'right',
                'accent_color' => '#f59e0b',
            ],
            [
                'id' => 'benefits',
                'type' => 'benefits',
                'label' => 'Benefits, Outcomes & Why Join',
                'enabled' => true,
                'heading' => 'এই ফ্রি সেশন থেকে যা শিখবেন ও সুবিধা (Benefits & Learning Outcomes)',
                'outcomes' => [
                    'বিউটি ও মেকআপ ইন্ডাস্ট্রিতে ক্যারিয়ার ও আয়ের বাস্তবসম্মত রোডম্যাপ',
                    'হাইজিন, স্কিন প্রেপ ও প্রফেশনাল টুলস পরিচিতি',
                    'কম পুঁজিতে হোম-স্টুডিও বা বিউটি পার্লার শুরু করার কৌশল',
                    'RDH Academy-এর কোর্স, ইন্টার্নশিপ ও সার্টিফিকেশন গাইডলাইন',
                ],
                'side_heading' => 'কেন এই সেশনটি মিস করবেন না?',
                'side_bullets' => [
                    '৮০% প্র্যাকটিক্যাল ও ২০% থিওরি লার্নিং মেথডের লাইভ পরিচিতি',
                    'ফ্রি কাউন্সেলিং ও ক্যারিয়ার গাইডলাইন',
                    'সেশন শেষে RDH Academy-এর ডিসকাউন্ট ভাউচার ও গাইড',
                ],
                'side_cta' => 'সিট কনফার্ম করুন ↑',
            ],
            [
                'id' => 'testimonials',
                'type' => 'testimonials',
                'label' => 'Student Testimonials',
                'enabled' => false,
                'heading' => 'শিক্ষার্থীদের অভিজ্ঞতা (Student Stories)',
                'subtitle' => 'RDH Academy থেকে প্রশিক্ষণ নিয়ে যারা নিজের ক্যারিয়ার গড়ে তুলেছেন',
            ],
        ];
    }

    public function getSections(): array
    {
        return $this->getSectionsForPage('free-session');
    }

    public function saveSections(array $sections): void
    {
        $this->saveSectionsForPage('free-session', $sections);
    }

    public function resetToDefault(): void
    {
        $this->resetPageToDefault('free-session');
    }
}
