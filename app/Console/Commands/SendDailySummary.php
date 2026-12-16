<?php

// Save as: app/Console/Commands/SendDailySummary.php
// Run now:        php artisan farm:daily-summary
// Run past date:  php artisan farm:daily-summary 2026-12-14

namespace App\Console\Commands;

use App\Models\MilkRecord;
use App\Models\MilkSale;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendDailySummary extends Command
{
    protected $signature = 'farm:daily-summary {date?}';
    protected $description = 'Send one WhatsApp summary of milk production and milk sold';

    public function handle(WhatsAppService $whatsapp): int
    {
        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : now();

        $day = $date->toDateString();

        // ---------- MILKING RECORDS ----------
        $records = MilkRecord::with('animal')
            ->whereDate('record_date', $day)
            ->get();

        $produced = (float) $records->sum('litres');

        $perCow = $records
            ->groupBy('animal_id')
            ->map(function ($group) {
                $animal = $group->first()->animal;
                $label  = $animal
                    ? trim($animal->tag . ' ' . ($animal->name ?? ''))
                    : 'Unknown';

                return ['label' => $label, 'litres' => (float) $group->sum('litres')];
            })
            ->sortByDesc('litres');

        // ---------- MILK SOLD (litres) ----------
        $milkSold = (float) (MilkSale::whereDate('sold_date', $day)->value('litres') ?? 0);

        // ---------- BUILD ONE MESSAGE ----------
        $msg  = " *MUHOKO DAIRY FARM*\n";
        $msg .= "_Fresh Milk_\n";
        $msg .= "━━━━━━━━━━━━━━\n";
        $msg .= "*Daily Summary* - " . $date->format('d M Y') . "\n\n";

        $msg .= "*MILKING*\n";
        if ($records->isEmpty()) {
            $msg .= "No milking records today.\n";
        } else {
            $msg .= "Produced: {$produced} L from {$perCow->count()} cows\n";
            $msg .= "Sold: {$milkSold} L\n";
            $msg .= "Not sold: " . round($produced - $milkSold, 2) . " L\n\n";
            $msg .= "Per cow:\n";
            foreach ($perCow as $cow) {
                $msg .= "- {$cow['label']}: {$cow['litres']} L\n";
            }
        }

        $msg .= "\n━━━━━━━━━━━━━━\n";
        $msg .= "_Muhoko Dairy Farm - Fresh Milk_";

        $whatsapp->notifyOwnersWithLogo(trim($msg));

        $this->info('Summary sent.');
        return self::SUCCESS;
    }
}

/*
 * ---------- SCHEDULE IT ----------
 * In routes/console.php add:
 *
 *   use Illuminate\Support\Facades\Schedule;
 *   Schedule::command('farm:daily-summary')->dailyAt('19:00');
 *
 * Server cron (runs the scheduler every minute):
 *   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
 */