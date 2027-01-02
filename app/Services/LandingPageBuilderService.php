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
                'image' => '/images/hero-founder.jpg',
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
                'label' => '01 · About Hero',
                'enabled' => true,
                'eyebrow' => 'ABOUT RDH ACADEMY · OUR STORY',
                'heading' => 'দক্ষতা থেকে আত্মবিশ্বাস, আত্মবিশ্বাস থেকে সফলতা।',
                'body' => 'RDH Academy of Beautification একটি পেশাদার বিউটি ট্রেনিং ইনস্টিটিউট, যেখানে নারীরা আধুনিক বিউটি স্কিল, বাস্তব অভিজ্ঞতা এবং সঠিক দিকনির্দেশনার মাধ্যমে নিজেদের ক্যারিয়ার গড়ে তোলার সুযোগ পান।',
                'primary_cta_text' => 'আমাদের কোর্সসমূহ দেখুন',
                'primary_cta_url' => '/courses',
                'secondary_cta_text' => 'ফ্রি কাউন্সেলিং বুক করুন',
                'secondary_cta_url' => '/free-session',
                'image' => '/images/hero-salon.jpg',
                'badge_title' => 'Est. 2020',
                'badge_subtitle' => 'Mirpur-6 Studio, Dhaka',
            ],
            [
                'id' => 'about_stats',
                'type' => 'about_stats',
                'label' => '02 · Academy at a Glance',
                'enabled' => true,
                's1_value' => '10,000+',
                's1_label' => 'Salon Clients',
                's1_sub' => 'Real-world beauty & makeover experience',
                's2_value' => '5,000+',
                's2_label' => 'Learners',
                's2_sub' => 'Trained across Bangladesh',
                's3_value' => '80%',
                's3_label' => 'Practical Training',
                's3_sub' => 'Hands-on practice with 20% theory',
                's4_value' => '2020',
                's4_label' => 'Established',
                's4_sub' => 'Built from RDH Makeover & Skin Care Salon',
            ],
            [
                'id' => 'about_story',
                'type' => 'about_story',
                'label' => '03 · Our Story',
                'enabled' => true,
                'eyebrow' => 'OUR STORY · SINCE 2020',
                'heading' => 'একটি ছোট স্বপ্ন থেকে একটি বড় উদ্যোগ',
                'image' => '/images/learn-offline.jpg',
                'paragraphs' => [
                    'RDH Academy of Beautification-এর যাত্রা শুরু হয় ২০২০ সালে, RDH Makeover & Skin Care Salon-এর অভিজ্ঞতা ও সাফল্যের ধারাবাহিকতায়।',
                    'আমরা লক্ষ্য করেছি, অনেক নারী বিউটি ইন্ডাস্ট্রিতে কাজ করতে আগ্রহী হলেও সঠিক প্রশিক্ষণ, বাস্তব অভিজ্ঞতা এবং প্রয়োজনীয় দিকনির্দেশনার অভাবে নিজেদের দক্ষতা কাজে লাগাতে পারেন না।',
                    'এই জায়গা থেকেই RDH Academy-এর উদ্যোগ।',
                    'আমরা এমন একটি প্রশিক্ষণ পরিবেশ তৈরি করতে চেয়েছি, যেখানে একজন শিক্ষার্থী শুধু বইয়ের জ্ঞান নয়, বাস্তব কাজের অভিজ্ঞতাও অর্জন করতে পারবেন।',
                    'আমাদের বিশ্বাস, একটি দক্ষতা একজন মানুষের জীবন বদলে দিতে পারে।',
                ],
            ],
            [
                'id' => 'about_pillars',
                'type' => 'about_pillars',
                'label' => '04 · Mission, Vision & Values',
                'enabled' => true,
                'eyebrow' => 'PURPOSE & PRINCIPLES',
                'heading' => 'Mission, Vision & Core Values',
                'mission_title' => 'OUR MISSION',
                'mission_body' => 'মানসম্মত, আধুনিক ও বাস্তবমুখী বিউটি প্রশিক্ষণের মাধ্যমে দক্ষ এবং আত্মবিশ্বাসী প্রফেশনাল তৈরি করা।',
                'vision_title' => 'OUR VISION',
                'vision_body' => 'বাংলাদেশের বিউটি ইন্ডাস্ট্রিতে দক্ষ জনশক্তি তৈরি এবং নারীদের স্বাবলম্বী হওয়ার সুযোগ সম্প্রসারণ করা।',
                'values_title' => 'OUR VALUES',
                'values' => [
                    'Quality Education',
                    'Practical Learning',
                    'Creativity',
                    'Professionalism',
                    "Women's Empowerment",
                    'Continuous Growth',
                ],
            ],
            [
                'id' => 'about_why',
                'type' => 'about_why',
                'label' => '05 · Why Choose RDH Academy',
                'enabled' => true,
                'eyebrow' => 'THE RDH DIFFERENCE',
                'heading' => 'কেন RDH Academy বেছে নেবেন?',
                'items' => [
                    'Industry-Based Training | বাস্তব বিউটি ইন্ডাস্ট্রির কাজের অভিজ্ঞতার ভিত্তিতে তৈরি প্রশিক্ষণ।',
                    '80% Practical Learning | হাতে-কলমে অনুশীলন এবং বাস্তব কাজের মাধ্যমে শেখার সুযোগ।',
                    'Experienced Trainers | অভিজ্ঞ প্রশিক্ষকদের কাছ থেকে প্রয়োজনীয় কৌশল ও গাইডলাইন শেখা।',
                    'Multiple Learning Formats | Recorded, Live Online এবং Offline Classroom Training।',
                    'Career-Focused Guidance | পেশাগত দক্ষতা, ক্লায়েন্ট হ্যান্ডলিং ও কাজের প্রস্তুতি।',
                    'Supportive Learning Environment | শিক্ষার্থীদের শেখা, অনুশীলন এবং আত্মবিশ্বাস তৈরির সহায়ক পরিবেশ।',
                ],
            ],
            [
                'id' => 'about_faculty',
                'type' => 'about_faculty',
                'label' => '06 · Founder & Principal Trainer',
                'enabled' => true,
                'eyebrow' => 'FOUNDER & PRINCIPAL TRAINER',
                'name' => 'হাবিবা আক্তার · Habiba Akter',
                'designation' => 'Founder & Principal Trainer · RDH Academy of Beautification',
                'badge' => 'Founder',
                'image' => '/images/founder-award-2025.webp',
                'bio_paragraphs' => [
                    'আমি নিজেও একসময় শুধু স্বপ্ন দেখতাম। ছোট একটি সেলুন দিয়ে আমার যাত্রা শুরু হয়েছিল। এই পথচলায় আমি বুঝেছি, সঠিক প্রশিক্ষণ এবং দিকনির্দেশনা একজন নারীর জীবনে কত বড় পরিবর্তন আনতে পারে।',
                    'RDH Academy প্রতিষ্ঠার মূল উদ্দেশ্য হলো নারীদের দক্ষ করে তোলা, তাদের আত্মবিশ্বাস বাড়ানো এবং নিজেদের পায়ে দাঁড়ানোর সুযোগ তৈরি করা।',
                    'আমি বিশ্বাস করি, প্রত্যেক নারীর মধ্যে নিজেকে প্রতিষ্ঠিত করার ক্ষমতা রয়েছে।',
                ],
                'quote' => '“She mentors, inspires, and shows you how.”',
                'achievements_heading' => 'Verified Experience & Milestones',
                'achievements' => [
                    'Founder of RDH Makeover & Skin Care Salon',
                    'Founder of RDH Academy of Beautification (2020)',
                    '12+ Years of Beauty Industry & Salon Entrepreneurship Experience',
                    '80% Practical & 20% Theory Training Approach',
                ],
            ],
            [
                'id' => 'about_philosophy',
                'type' => 'about_philosophy',
                'label' => '07 · Training Philosophy',
                'enabled' => true,
                'badge' => '80% Practical · 20% Theory',
                'heading' => 'Learn by Doing',
                'subtitle' => 'A structured four-stage training methodology designed to turn observation into mastery.',
                'stages' => [
                    'Learn | প্রয়োজনীয় তত্ত্ব ও কৌশল বোঝা।',
                    'Observe | প্রশিক্ষকের ডেমোনস্ট্রেশন দেখা।',
                    'Practice | নিজে হাতে-কলমে কাজ অনুশীলন করা।',
                    'Improve | ফিডব্যাক নিয়ে দক্ষতা উন্নত করা।',
                ],
            ],
            [
                'id' => 'about_programs',
                'type' => 'about_programs',
                'label' => '08 · Training Programs',
                'enabled' => true,
                'eyebrow' => 'TRAINING PROGRAMS',
                'heading' => 'Explore Your Passion. Build Your Skills.',
                'items' => [
                    'Hair Styling & Haircut | hair | /images/learn-live.jpg',
                    'Hair Colour & Hair Treatment | hair | /images/learn-recorded.jpg',
                    'Professional Makeup | makeup | /images/hero-salon.jpg',
                    'Facial & Skincare | facial | /images/learn-offline.jpg',
                    'Hydra Facial | hydra | /images/learn-recorded.jpg',
                    'Manicure & Pedicure | manicure | /images/learn-offline.jpg',
                    'Threading & Piercing | threading | /images/learn-live.jpg',
                ],
            ],
            [
                'id' => 'about_learning',
                'type' => 'about_learning',
                'label' => '09 · Learning Opportunities',
                'enabled' => true,
                'eyebrow' => 'FLEXIBLE FORMATS',
                'heading' => 'Learning Opportunities',
                'f1_badge' => 'Self-Paced',
                'f1_title' => 'Recorded Online Courses',
                'f1_desc' => 'নিজের সুবিধামতো সময়ে ভিডিও লেসন দেখে শিখুন।',
                'f1_image' => '/images/learn-recorded.jpg',
                'f1_url' => '/courses?category=recorded',
                'f2_badge' => 'Interactive',
                'f2_title' => 'Live Online Courses',
                'f2_desc' => 'লাইভ ক্লাসে প্রশিক্ষকের কাছ থেকে শিখুন এবং প্রশ্ন করুন।',
                'f2_image' => '/images/learn-live.jpg',
                'f2_url' => '/courses?category=online',
                'f3_badge' => 'Mirpur-6 Campus',
                'f3_title' => 'Offline / Classroom Training',
                'f3_desc' => 'স্টুডিওতে সরাসরি প্রশিক্ষণ ও হাতে-কলমে অনুশীলনের সুযোগ।',
                'f3_image' => '/images/learn-offline.jpg',
                'f3_url' => '/courses?category=offline',
            ],
            [
                'id' => 'about_careers',
                'type' => 'about_careers',
                'label' => '10 · Career Opportunities',
                'enabled' => true,
                'eyebrow' => 'CAREER PATHWAYS',
                'heading' => 'Your Skills Can Create New Opportunities',
                'description' => 'বিউটি ইন্ডাস্ট্রি শুধু সৌন্দর্যচর্চার মধ্যে সীমাবদ্ধ নয়। সঠিক দক্ষতা ও অভিজ্ঞতা অর্জনের মাধ্যমে এই খাতে বিভিন্ন পেশাগত সুযোগ তৈরি হতে পারে।',
                'items' => [
                    'Professional Beautician | Delivering full-spectrum skin, hair, and personal care services with confidence.',
                    'Makeup Artist | Working across bridal, party, editorial, and special-event beauty styling.',
                    'Salon Professional | Serving clients in established beauty salons with structured hygiene and consultation skills.',
                    'Beauty Entrepreneur | Building an independent home studio, freelance service, or beauty brand.',
                ],
            ],
            [
                'id' => 'about_gallery',
                'type' => 'about_gallery',
                'label' => '11 · Inside Our Academy',
                'enabled' => true,
                'eyebrow' => 'INSIDE OUR ACADEMY',
                'heading' => 'A Place Where Skills Come to Life',
                'img1' => '/images/hero-salon.jpg',
                'img1_label' => 'Training Studio',
                'img2' => '/images/learn-offline.jpg',
                'img2_label' => 'Practical Demonstrations',
                'img3' => '/images/learn-recorded.jpg',
                'img3_label' => 'Professional Equipment',
                'img4' => '/images/learn-live.jpg',
                'img4_label' => 'Student Activities',
            ],
            [
                'id' => 'about_stories',
                'type' => 'about_stories',
                'label' => '12 · Student Experiences',
                'enabled' => true,
                'eyebrow' => 'STUDENT EXPERIENCES',
                'heading' => 'Every Student Has a Story',
            ],
            [
                'id' => 'about_admissions',
                'type' => 'about_admissions',
                'label' => '13 · Admission Information',
                'enabled' => true,
                'eyebrow' => 'ADMISSION INFORMATION',
                'heading' => 'Start Your Learning Journey',
                'policy_heading' => 'Eligibility & Policy',
                'bullets' => [
                    'ন্যূনতম এসএসসি পাস ও বয়স ১৬ বছর বা তার বেশি',
                    'ফ্রি কাউন্সেলিং সেশন ও মাসিক কিস্তিতে পেমেন্টের সুবিধা',
                    'সকাল ১০টা – রাত ৮টা (শুক্রবার বন্ধ)',
                ],
                'campus_label' => 'Campus & Admissions Desk',
                'steps_heading' => '5-Step Admission Process',
                'steps' => [
                    'Choose Your Course | Browse Online, Recorded, or Offline Studio programs that match your goals.',
                    'Book Free Counselling | Speak with our admissions team for course & career guidance.',
                    'Understand Course Details | Review curriculum, batch schedule, and training requirements.',
                    'Complete Registration | Confirm your seat online through our secure enrollment checkout.',
                    'Start Learning | Access your student portal, lessons, and hands-on studio sessions.',
                ],
                'cta_text' => 'Book Free Counselling',
                'cta_url' => '/free-session',
            ],
            [
                'id' => 'about_faq_cta',
                'type' => 'about_faq_cta',
                'label' => '14 · FAQ & Final CTA',
                'enabled' => true,
                'faq_eyebrow' => 'QUESTIONS & ANSWERS',
                'faq_heading' => 'Frequently Asked Questions',
                'faqs' => [
                    'What courses are available? | RDH Academy offers professional training in Beautification, Makeup, Bridal Styling, Haircut & Hair Styling, Hair Rebonding & Colour, Skincare & Hydra Facial, Manicure & Pedicure, and Threading & Piercing.',
                    'Can beginners join? | Yes. Our courses are structured for beginners to advanced learners (minimum SSC pass and age 16+), starting from fundamentals before moving to advanced techniques.',
                    'Are online and offline classes available? | Yes. You can learn through Recorded Online Courses, Live Online Classes, or Offline Classroom Training at our Mirpur-6, Dhaka studio campus.',
                    'Is practical training included? | Yes. Our training model focuses on 80% practical hands-on learning and 20% theory so students gain real studio confidence.',
                    'Are certificates provided? | Yes. Students receive a verifiable RDH Academy certificate upon completing their course, which can be verified online via our Certificate Verification page.',
                    'How can students enroll? | You can choose any course on our website and complete enrollment online, or book a Free Counselling Session first to get guidance from our admissions team.',
                ],
                'cta_heading' => 'আপনার দক্ষতার যাত্রা শুরু হোক আজ থেকেই।',
                'cta_primary_text' => 'Explore Courses',
                'cta_primary_url' => '/courses',
                'cta_secondary_text' => 'Contact Us',
                'cta_secondary_url' => '/contact',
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
                'badge' => '১০০% ফ্রি ওরিয়েন্টেশন সেশন',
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
