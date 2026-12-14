<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Setting::getValue('gtm_id')) {
            Setting::setValue('gtm_id', 'GTM-MPXK36F7');
        }
    }

    public function down(): void
    {
        // Preserve user-configured GTM ID
    }
};
