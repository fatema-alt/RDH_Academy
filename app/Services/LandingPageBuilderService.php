<?php

namespace App\Services;

use App\Models\Setting;

class LandingPageBuilderService
{
    public const SETTING_KEY = 'free_session_builder';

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
        $raw = Setting::getValue(self::SETTING_KEY);
        if (!$raw) {
            return $this->defaultSections();
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded)) {
            return $this->defaultSections();
        }

        $defaultsById = collect($this->defaultSections())->keyBy('id');
        $merged = [];
        foreach ($decoded as $item) {
            $id = $item['id'] ?? null;
            if ($id && $defaultsById->has($id)) {
                $merged[] = array_merge($defaultsById->get($id), $item);
            }
        }

        // Append any new default sections not yet in saved config
        $savedIds = collect($merged)->pluck('id')->all();
        foreach ($this->defaultSections() as $def) {
            if (!in_array($def['id'], $savedIds, true)) {
                $merged[] = $def;
            }
        }

        return $merged;
    }

    public function saveSections(array $sections): void
    {
        Setting::setValue(self::SETTING_KEY, json_encode(array_values($sections), JSON_UNESCAPED_UNICODE), 'landing_builder');
    }

    public function resetToDefault(): void
    {
        Setting::setValue(self::SETTING_KEY, null, 'landing_builder');
    }
}
