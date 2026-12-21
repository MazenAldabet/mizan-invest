<?php

namespace App\Console\Commands;

use App\Domain\Analytics\AnalyticsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RegisterShariaPolicy extends Command
{
    protected $signature = 'sharia:register-policy {--approve-with= : Reference to qualified approval of this exact policy}';

    protected $description = 'Register the provisional deterministic policy, with explicit qualified approval when available';

    public function handle(): int
    {
        $key = ['family' => 'sharia', 'version' => AnalyticsClient::SHARIA_VERSION];
        DB::table('methodology_versions')->insertOrIgnore([[...$key, 'status' => 'draft']]);

        $reference = $this->option('approve-with');
        if ($reference !== null) {
            Validator::make(['review_reference' => $reference], ['review_reference' => ['required', 'string', 'min:10', 'max:255']])->validate();

            $updated = DB::table('methodology_versions')->where($key)->where('status', 'draft')->update([
                'status' => 'approved',
                'approved_at' => now(),
                'effective_at' => now(),
                'review_reference' => $reference,
            ]);
            $this->info($updated === 1 ? 'Recorded qualified policy approval.' : 'Policy was already approved or is not a draft.');

            return self::SUCCESS;
        }

        $this->info('Registered the provisional policy; no approval was granted.');

        return self::SUCCESS;
    }
}
