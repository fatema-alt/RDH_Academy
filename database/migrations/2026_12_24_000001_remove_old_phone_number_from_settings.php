<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $contactPhone = (string) Setting::getValue('contact_phone', '');
        if (str_contains($contactPhone, '01632956412')) {
            $cleaned = preg_replace('/\s*[\|·,]\s*$/', '', preg_replace('/^\s*[\|·,]\s*/', '', str_replace('01632956412', '', $contactPhone)));
            $cleaned = preg_replace('/\s*([\|·,])\s*\1+\s*/', ' $1 ', trim((string) $cleaned));
            Setting::setValue('contact_phone', trim((string) $cleaned), 'contact');
        }

        $bkashNumber = (string) Setting::getValue('bkash_number', '');
        if (str_contains($bkashNumber, '01632956412')) {
            Setting::setValue('bkash_number', '', 'commerce');
        }
    }

    public function down(): void
    {
        // No-op: do not restore removed phone number
    }
};
