<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\LeadComment;
use App\Models\LeadHistory;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Synthetic (non-PII) lead volume for staging benchmarks.
 *
 * NEVER run against production. Generates fake phones/names only.
 *
 *   TARGET_LEADS=10000 php artisan db:seed --class=PerfSyntheticLeadVolumeSeeder
 */
class PerfSyntheticLeadVolumeSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Refusing to seed synthetic volume in production.');

            return;
        }

        $target = max(100, (int) (getenv('TARGET_LEADS') ?: 10000));
        $withComments = (int) (getenv('COMMENTS_PER_LEAD') ?: 2);
        $chunk = 500;

        $stageIds = Stage::query()->where('stage_type', 'lead')->where('name', '!=', 'lead pool')->pluck('id')->all();
        if ($stageIds === []) {
            $this->command?->error('No lead stages found.');

            return;
        }

        $userIds = User::query()->limit(200)->pluck('id')->all();
        if ($userIds === []) {
            $this->command?->error('No users found.');

            return;
        }

        $existing = Lead::query()->count();
        $toCreate = max(0, $target - $existing);
        $this->command?->info("Existing leads={$existing}; creating {$toCreate} synthetic leads (target {$target}).");

        $now = now();
        for ($offset = 0; $offset < $toCreate; $offset += $chunk) {
            $batch = min($chunk, $toCreate - $offset);
            $rows = [];
            for ($i = 0; $i < $batch; $i++) {
                $n = $existing + $offset + $i + 1;
                $owner = $userIds[array_rand($userIds)];
                $rows[] = [
                    'lead_name' => 'Synth Lead '.$n,
                    'first_name' => 'Synth'.$n,
                    'last_name' => 'User',
                    'work_phone' => '9715'.str_pad((string) ($n % 100000000), 8, '0', STR_PAD_LEFT),
                    'email' => 'synth'.$n.'@example.test',
                    'stage_id' => $stageIds[array_rand($stageIds)],
                    'responsible_person_id' => $owner,
                    'added_by' => $owner,
                    'created_at' => $now->copy()->subDays(random_int(0, 365)),
                    'updated_at' => $now,
                    'bitrix24_last_activity_at' => $now->copy()->subDays(random_int(0, 90)),
                ];
            }
            DB::table('leads')->insert($rows);

            if ($withComments > 0) {
                $newIds = Lead::query()->orderByDesc('id')->limit($batch)->pluck('id');
                $comments = [];
                $histories = [];
                foreach ($newIds as $leadId) {
                    $owner = $userIds[array_rand($userIds)];
                    $histories[] = [
                        'lead_id' => $leadId,
                        'user_id' => $owner,
                        'changes' => json_encode(['action' => 'created', 'name' => 'Synth']),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    for ($c = 0; $c < $withComments; $c++) {
                        $comments[] = [
                            'lead_id' => $leadId,
                            'user_id' => $owner,
                            'comment' => 'Synthetic comment '.Str::random(8),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                foreach (array_chunk($histories, 500) as $hChunk) {
                    DB::table('lead_histories')->insert($hChunk);
                }
                foreach (array_chunk($comments, 500) as $cChunk) {
                    DB::table('lead_comments')->insert($cChunk);
                }
            }

            $this->command?->info('Progress: '.($existing + $offset + $batch).'/'.$target);
        }

        $this->command?->info('Done. leads='.Lead::query()->count());
    }
}
