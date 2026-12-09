<?php

namespace App\Console\Commands;

use App\Models\Integration;
use App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Read-only: explains, per Facebook form, why leads do (or don't) arrive automatically.
 *
 *   php artisan meta:diagnose-forms                 all integrations with a form id
 *   php artisan meta:diagnose-forms --form=123      one form
 *   php artisan meta:diagnose-forms --days=14       compare the last 14 days (default 30)
 */
class MetaDiagnoseFormsCommand extends Command
{
    protected $signature = 'meta:diagnose-forms
        {--form= : Only this Facebook form id}
        {--integration= : Only this integration id}
        {--days=30 : How many days of Meta leads to compare with the CRM}
        {--from= : Start date Y-m-d, UAE calendar day (overrides --days)}
        {--to= : End date Y-m-d, UAE calendar day (default today)}
        {--list : Print every Meta lead with its CRM status}
        {--no-logs : Skip scanning storage/logs/laravel.log}';

    protected $description = 'Explain, per Facebook form, why Meta leads are or are not created automatically';

    private const GRAPH = 'https://graph.facebook.com/v18.0';

    private string $token = '';
    private string $appId = '';
    /** page_id => page access token (null = token user has no access to the page) */
    private array $pageTokens = [];
    /** page_id => [subscribed(bool|null), detail] */
    private array $pageSubs = [];
    /** Meta / CRM / missing counts of the form being diagnosed. */
    private array $counts = [];
    private Carbon $since;
    private Carbon $until;
    private string $period = '';

    public function handle(): int
    {
        $this->token = (string) config('services.meta.access_token');
        $this->appId = (string) config('services.meta.app_id');

        if ($this->token === '') {
            $this->error('META_ACCESS_TOKEN is not set — nothing can arrive from Meta.');
            return self::FAILURE;
        }

        $this->checkToken();
        $this->loadPageTokens();
        $logStats = $this->option('no-logs') ? null : $this->scanLogs();

        $integrations = Integration::query()
            ->whereNotNull('facebook_form_id')->where('facebook_form_id', '!=', '')
            ->when($this->option('form'), fn ($q, $f) => $q->where('facebook_form_id', $f))
            ->when($this->option('integration'), fn ($q, $i) => $q->where('id', $i))
            ->orderBy('facebook_form_id')->orderBy('id')
            ->get();

        if ($integrations->isEmpty()) {
            $this->warn('No integrations with a Facebook form id matched.');
            return self::SUCCESS;
        }

        // The webhook picks the first ACTIVE integration per form (same page first, then lowest id).
        $allForForms = Integration::whereIn('facebook_form_id', $integrations->pluck('facebook_form_id')->unique())
            ->orderBy('id')->get()->groupBy('facebook_form_id');

        $days = max(1, (int) $this->option('days'));
        $tz = 'Asia/Dubai';
        if ($this->option('from')) {
            // Calendar days in UAE time — same as Meta Leads Center / Ads Manager date pickers.
            $this->since = Carbon::parse($this->option('from'), $tz)->startOfDay();
            $this->until = $this->option('to') ? Carbon::parse($this->option('to'), $tz)->endOfDay() : now($tz)->endOfDay();
            $this->period = $this->since->toDateString() . ' → ' . $this->until->toDateString() . ' (UAE)';
        } else {
            $this->since = now()->subDays($days);
            $this->until = now();
            $this->period = "Last {$days} days (rolling, from " . $this->since->copy()->setTimezone($tz)->format('Y-m-d H:i') . ' UAE)';
        }
        $this->line('Period: ' . $this->period);
        $summary = [];

        // One check per form: the integration the webhook would actually use (others are copies).
        $perForm = $integrations->groupBy('facebook_form_id')->map(function ($group, $formId) use ($allForForms) {
            $siblings = $allForForms[$formId] ?? $group;
            return $siblings->where('status', 'active')->sortBy('id')->first() ?? $group->first();
        });

        foreach ($perForm as $integration) {
            $siblings = $allForForms[$integration->facebook_form_id] ?? collect();
            [$verdict, $lines] = $this->diagnose($integration, $siblings, $days, $logStats);

            $this->newLine();
            $this->line(str_repeat('─', 90));
            $this->line(sprintf('<options=bold>Form %s</>  —  integration #%d "%s" [%s]',
                $integration->facebook_form_id, $integration->id, $integration->name, $integration->status));
            foreach ($lines as [$level, $text]) {
                $tag = ['ok' => '<fg=green>  OK </>', 'bad' => '<fg=red> FAIL</>', 'warn' => '<fg=yellow> WARN</>', 'info' => '<fg=gray> info</>'][$level];
                $this->line("$tag  $text");
            }
            $this->line('  <options=bold>→ ' . $verdict . '</>');

            $summary[] = [
                $integration->facebook_form_id,
                '#' . $integration->id . ($siblings->count() > 1 ? ' (+' . ($siblings->count() - 1) . ' copies)' : ''),
                mb_strimwidth($integration->name, 0, 30, '…'),
                $this->counts['meta'] ?? '-', $this->counts['auto'] ?? '-', $this->counts['late'] ?? '-', $this->counts['missing'] ?? '-',
                $verdict,
            ];
        }

        $this->newLine();
        $this->line('Period: ' . $this->period);
        $this->table(['Form id', 'Integration', 'Name', 'Meta', 'Auto', 'Imported', 'Missing', 'Why'], $summary);

        return self::SUCCESS;
    }

    private function diagnose(Integration $integration, $siblings, int $days, ?array $logStats): array
    {
        $lines = [];
        $verdict = null;
        $this->counts = [];
        $fail = function (string $why) use (&$verdict) { $verdict ??= $why; };
        $formId = (string) $integration->facebook_form_id;

        // 1. Integration state / duplicates ------------------------------------------------
        if ($integration->status !== 'active') {
            $lines[] = ['bad', 'Integration is inactive — the webhook ignores inactive integrations.'];
            $fail('Integration is INACTIVE');
        }

        $winner = $siblings->where('status', 'active')
            ->sortBy(fn ($i) => [(string) $i->page_id === (string) $integration->page_id ? 0 : 1, $i->id])
            ->first();
        if ($siblings->count() > 1) {
            $lines[] = ['warn', 'Form is used by ' . $siblings->count() . ' integrations: #' . $siblings->pluck('id')->implode(', #')];
            if ($winner && $winner->id !== $integration->id && $integration->status === 'active') {
                $lines[] = ['bad', "Webhook leads go to integration #{$winner->id}, not this one."];
                $fail("Duplicate — leads go to integration #{$winner->id}");
            }
        }

        // 2. Can our token read the form? ---------------------------------------------------
        $form = $this->get("/{$formId}", ['fields' => 'id,name,status,page{id,name},leads_count']);
        if (isset($form['error'])) {
            $lines[] = ['bad', 'Token cannot read the form: ' . $this->err($form)];
            $fail('Token cannot read form (' . $this->errShort($form) . ')');
            return [$verdict, $lines];
        }

        $formPageId = (string) ($form['page']['id'] ?? $integration->page_id);
        $lines[] = ['ok', sprintf('Form "%s" status=%s, page %s (%s), lifetime leads=%s',
            $form['name'] ?? '?', $form['status'] ?? '?', $formPageId, $form['page']['name'] ?? '?', $form['leads_count'] ?? '?')];

        if (($form['status'] ?? 'ACTIVE') !== 'ACTIVE') {
            $lines[] = ['warn', 'Form is ' . $form['status'] . ' on Meta — it no longer collects new leads.'];
        }
        if ($integration->page_id && (string) $integration->page_id !== $formPageId) {
            $lines[] = ['warn', "Integration saved with page {$integration->page_id}, but the form belongs to page {$formPageId}."];
        }

        // 3. Is the page subscribed to our app for "leadgen"? (no subscription = no webhook) -
        [$subscribed, $subDetail] = $this->pageSubscription($formPageId);
        if ($subscribed === true) {
            $lines[] = ['ok', 'Page is subscribed to the app for leadgen webhooks.'];
        } elseif ($subscribed === false) {
            $lines[] = ['bad', 'Page is NOT subscribed to the app for leadgen: ' . $subDetail];
            $fail('Page not subscribed to webhook (leadgen)');
        } else {
            $lines[] = ['warn', 'Could not check page subscription: ' . $subDetail];
        }

        // 4. Compare Meta leads vs CRM leads for the period ---------------------------------
        $since = $this->since;
        $metaLeads = $this->formLeads($formId, $this->since, $this->until);
        if (isset($metaLeads['error'])) {
            $lines[] = ['bad', 'Cannot list form leads: ' . $this->err($metaLeads)];
            $fail('Cannot read form leads (' . $this->errShort($metaLeads) . ')');
            return [$verdict, $lines];
        }

        $ids = array_column($metaLeads, 'id');
        $inCrm = $ids ? Lead::withoutGlobalScopes()->withTrashed()
            ->whereIn('meta_lead_id', $ids)
            ->get(['id', 'meta_lead_id', 'integration_id', 'deleted_at', 'merged_into_lead_id', 'brand_key', 'created_at'])
            ->keyBy('meta_lead_id') : collect();
        $missing = array_values(array_filter($metaLeads, fn ($l) => !$inCrm->has($l['id'])));
        $otherIntegration = $inCrm->filter(fn ($l) => $l->integration_id && (int) $l->integration_id !== (int) $integration->id)->count();
        $trashed = $inCrm->filter(fn ($l) => $l->deleted_at)->count();
        $merged = $inCrm->filter(fn ($l) => $l->merged_into_lead_id)->count();
        // How did each lead get in? created_at is Meta's submit time; the first history row is
        // when the CRM really saved it. Saved within 15 min = webhook (auto); later = backfill/import.
        $savedAt = $inCrm->isEmpty() ? collect() : \Illuminate\Support\Facades\DB::table('lead_histories')
            ->whereIn('lead_id', $inCrm->pluck('id'))
            ->groupBy('lead_id')
            ->selectRaw('lead_id, MIN(created_at) as saved_at')
            ->pluck('saved_at', 'lead_id');
        $delayMin = function ($crm, string $metaTime) use ($savedAt): ?int {
            $saved = $savedAt[$crm->id] ?? null;
            return $saved ? (int) round((Carbon::parse($saved)->timestamp - Carbon::parse($metaTime)->timestamp) / 60) : null;
        };
        $auto = 0;
        $late = 0;
        foreach ($metaLeads as $ml) {
            if ($crm = $inCrm->get($ml['id'])) {
                $d = $delayMin($crm, $ml['created_time']);
                $d !== null && $d > 15 ? $late++ : $auto++;
            }
        }
        $this->counts = ['meta' => count($ids), 'crm' => $inCrm->count(), 'auto' => $auto, 'late' => $late, 'missing' => count($missing)];

        $lines[] = [$missing ? 'bad' : 'ok', sprintf('%s: %d leads on Meta, %d in CRM, %d MISSING%s%s%s',
            $this->period, count($ids), $inCrm->count(), count($missing),
            $otherIntegration ? ", {$otherIntegration} saved under another integration" : '',
            $trashed ? ", {$trashed} deleted in CRM (hidden in CRM screens)" : '',
            $merged ? ", {$merged} merged into another lead (hidden in CRM screens)" : '')];
        if ($inCrm->isNotEmpty()) {
            $lines[] = [$late ? 'bad' : 'ok', "Of the CRM leads: {$auto} arrived automatically (webhook), {$late} were saved late (backfill/import, NOT automatic)"];
        }

        if ($this->option('list')) {
            foreach ($metaLeads as $ml) {
                $crm = $inCrm->get($ml['id']);
                $d = $crm ? $delayMin($crm, $ml['created_time']) : null;
                $how = $crm ? ($d === null ? ' (save time unknown)' : ($d > 15
                    ? ' <fg=yellow>imported ' . $this->humanDelay($d) . ' later</>'
                    : ' <fg=green>auto</>')) : '';
                $state = !$crm ? '<fg=red>MISSING</>' : ('CRM #' . $crm->id . $how
                    . ($crm->deleted_at ? ' <fg=yellow>[deleted]</>' : '')
                    . ($crm->merged_into_lead_id ? " <fg=yellow>[merged into #{$crm->merged_into_lead_id}]</>" : '')
                    . ($crm->integration_id && (int) $crm->integration_id !== (int) $integration->id ? " [integration #{$crm->integration_id}]" : '')
                    . ($crm->brand_key ? " [{$crm->brand_key}]" : ''));
                $lines[] = ['info', sprintf('  %s  %s  %s', $this->uae($ml['created_time']), str_pad($ml['id'], 18), $state)];
            }
        }

        $lastCrm = Lead::withoutGlobalScopes()->where('integration_id', $integration->id)->max('created_at');
        $lines[] = ['info', 'Last CRM lead for this integration: ' . ($lastCrm ?: 'never')];

        if ($missing) {
            $newest = $missing[0];
            $oldest = end($missing);
            $lines[] = ['info', sprintf('Missing range: %s → %s (UAE)',
                $this->uae($oldest['created_time']), $this->uae($newest['created_time']))];

            // Can we fetch a missing lead the way the webhook does? If not → that's the reason.
            $probe = $this->get('/' . $newest['id'], ['fields' => 'created_time,ad_id,field_data']);
            if (isset($probe['error'])) {
                $lines[] = ['bad', 'Fetching a missing lead fails (webhook would fail the same way): ' . $this->err($probe)];
                $fail('Lead fetch fails (' . $this->errShort($probe) . ')');
            } else {
                $lines[] = ['ok', 'A missing lead can be fetched now → backfill will work.'];
            }

            if ($logStats !== null) {
                $noIntegration = $logStats['no_integration'][$formId] ?? 0;
                $storeErrors = $logStats['store_errors'][$integration->id] ?? [];
                $detected = $logStats['detected'][$formId] ?? 0;
                $lines[] = ['info', "laravel.log: {$detected} webhook hits for this form, {$noIntegration} 'no active integration', " . count($storeErrors) . ' store errors'];
                if ($storeErrors) {
                    $lines[] = ['bad', 'Last store error: ' . end($storeErrors)];
                    $fail('Lead save throws an error (see log)');
                }
                if ($detected === 0 && $subscribed !== false) {
                    $fail('Meta never sent webhooks for this form (check Leads Access / app on the page)');
                }
            }

            $fail(count($missing) . ' leads missing — cause unknown, run backfill: /api/get-from-meta-in-day/' . $formId . '?from=' . $since->toDateString());
        }

        if ($late > 0) {
            // A: leads submitted before the integration existed / last changed could not arrive automatically.
            $created = $integration->created_at;
            $changed = $integration->updated_at;
            $lateLeads = array_filter($metaLeads, function ($ml) use ($inCrm, $delayMin) {
                $crm = $inCrm->get($ml['id']);
                return $crm && ($d = $delayMin($crm, $ml['created_time'])) !== null && $d > 15;
            });
            $beforeCreated = count(array_filter($lateLeads, fn ($ml) => Carbon::parse($ml['created_time'])->lt($created)));
            $beforeChanged = count(array_filter($lateLeads, fn ($ml) => Carbon::parse($ml['created_time'])->lt($changed)));
            $lines[] = ['info', 'Integration created ' . $created->copy()->setTimezone('Asia/Dubai')->format('Y-m-d H:i')
                . ', last changed ' . $changed->copy()->setTimezone('Asia/Dubai')->format('Y-m-d H:i') . ' (UAE)'];

            // B/C: did Meta call us for this form?
            $hits = (int) ($logStats['detected'][$formId] ?? 0);
            $rejected = $logStats['no_integration'][$formId] ?? 0;
            if ($logStats !== null) {
                $lines[] = ['info', "laravel.log: {$hits} webhook calls from Meta for this form, {$rejected} rejected as 'no active integration'"];
            }

            if ($beforeCreated === $late) {
                $lines[] = ['warn', "All {$late} imported leads were submitted BEFORE this integration was created — they could not arrive automatically. New leads should."];
                $fail("Integration created after these leads — expected; watch new leads");
            } elseif ($rejected > 0) {
                $lines[] = ['bad', "Meta DID call the CRM, but {$rejected} calls found no active integration for this form (integration was off or had another form id then)."];
                $fail("Meta called, CRM rejected ({$rejected}x) — integration was off/changed" . ($beforeChanged ? ', fixed since ' . $changed->copy()->setTimezone('Asia/Dubai')->format('d M') : ''));
            } elseif ($logStats !== null && array_sum($logStats['detected']) === 0) {
                $lines[] = ['warn', 'The logs contain NO webhook calls for ANY form — logging of webhooks is off or logs were cleared, so the logs cannot show the cause.'];
                $fail('Cannot tell from logs (no webhook lines logged at all) — compare with a working form on the same page');
            } elseif ($logStats !== null && $hits === 0) {
                $lines[] = ['bad', 'Meta NEVER called the CRM for this form. Cause is on Meta: Business Settings → Integrations → Leads Access for this page must allow the CRM app.'];
                $fail('Meta never sends webhooks for this form — check Leads Access in Meta Business');
            } else {
                $fail($auto === 0
                    ? "Webhook NOT delivering — all {$late} leads came by import" . ($logStats === null ? ' (run without --no-logs for the cause)' : '')
                    : "Webhook partly failing — {$late} of " . ($auto + $late) . ' leads came by import');
            }
        }

        if ($verdict === null && count($ids) === 0) {
            $verdict = 'No leads on Meta in this period (nothing to receive)';
        }

        return [$verdict ?? 'OK — all leads arrived automatically', $lines];
    }

    // ── Meta helpers ─────────────────────────────────────────────────────────────────────

    private function checkToken(): void
    {
        $me = $this->get('/me', ['fields' => 'id,name']);
        if (isset($me['error'])) {
            $this->error('META_ACCESS_TOKEN is not valid: ' . $this->err($me));
            $this->error('If the token is expired, NO form will receive leads. Refresh it first.');
            return;
        }
        $this->info("Token belongs to: {$me['name']} ({$me['id']})");

        $perms = $this->get('/me/permissions');
        $granted = collect($perms['data'] ?? [])->where('status', 'granted')->pluck('permission')->all();
        foreach (['leads_retrieval', 'pages_manage_metadata', 'pages_show_list', 'pages_read_engagement'] as $p) {
            in_array($p, $granted, true)
                ? $this->line("  <fg=green>OK</>   permission {$p}")
                : $this->line("  <fg=red>MISS</> permission {$p}");
        }

        if ($this->appId !== '' && ($secret = (string) config('services.meta.app_secret')) !== '') {
            $dbg = $this->get('/debug_token', ['input_token' => $this->token, 'access_token' => $this->appId . '|' . $secret]);
            $exp = $dbg['data']['expires_at'] ?? null;
            if ($exp !== null) {
                $this->line('  Token expires: ' . ($exp === 0 ? 'never' : Carbon::createFromTimestamp($exp)->toDateTimeString()));
            }
        }
    }

    private function loadPageTokens(): void
    {
        $url = self::GRAPH . '/me/accounts';
        $params = ['access_token' => $this->token, 'fields' => 'id,name,access_token', 'limit' => 100];
        for ($i = 0; $i < 20 && $url; $i++) {
            $res = Http::timeout(20)->get($url, $params)->json() ?? [];
            foreach ($res['data'] ?? [] as $p) {
                $this->pageTokens[(string) $p['id']] = $p['access_token'] ?? null;
            }
            $url = $res['paging']['next'] ?? null;
            $params = [];
        }
        $this->line('Pages reachable by the token: ' . count($this->pageTokens));
    }

    private function pageSubscription(string $pageId): array
    {
        if (isset($this->pageSubs[$pageId])) {
            return $this->pageSubs[$pageId];
        }
        $pageToken = $this->pageTokens[$pageId] ?? null;
        if (!$pageToken) {
            return $this->pageSubs[$pageId] = [null, 'the token user is not admin of this page (not in /me/accounts)'];
        }

        $res = Http::timeout(20)->get(self::GRAPH . "/{$pageId}/subscribed_apps", ['access_token' => $pageToken])->json() ?? [];
        if (isset($res['error'])) {
            return $this->pageSubs[$pageId] = [null, $this->err($res)];
        }

        foreach ($res['data'] ?? [] as $app) {
            if ($this->appId === '' || (string) ($app['id'] ?? '') === $this->appId) {
                $fields = $app['subscribed_fields'] ?? [];
                return $this->pageSubs[$pageId] = in_array('leadgen', $fields, true)
                    ? [true, '']
                    : [false, 'app is installed but subscribed_fields = [' . implode(', ', $fields) . ']'];
            }
        }

        return $this->pageSubs[$pageId] = [false, 'our app is not in the page\'s subscribed_apps'];
    }

    /** Newest first, only id + created_time, since $since. */
    private function formLeads(string $formId, Carbon $since, Carbon $until): array
    {
        $url = self::GRAPH . "/{$formId}/leads";
        $params = [
            'access_token' => $this->token,
            'fields' => 'id,created_time',
            'limit' => 500,
            'filtering' => json_encode([
                ['field' => 'time_created', 'operator' => 'GREATER_THAN', 'value' => $since->timestamp - 1],
                ['field' => 'time_created', 'operator' => 'LESS_THAN', 'value' => $until->timestamp + 1],
            ]),
        ];
        $out = [];
        for ($i = 0; $i < 50 && $url; $i++) {
            $res = Http::timeout(30)->get($url, $params)->json() ?? [];
            if (isset($res['error'])) {
                return $out ?: $res;
            }
            $out = array_merge($out, $res['data'] ?? []);
            $url = $res['paging']['next'] ?? null;
            $params = [];
        }
        return $out;
    }

    private function get(string $path, array $params = []): array
    {
        try {
            return Http::timeout(20)->get(self::GRAPH . $path, $params + ['access_token' => $this->token])->json() ?? [];
        } catch (\Throwable $e) {
            return ['error' => ['message' => $e->getMessage()]];
        }
    }

    private function err(array $res): string
    {
        $e = $res['error'] ?? [];
        return trim(($e['message'] ?? 'unknown') . ' (code ' . ($e['code'] ?? '?') . (isset($e['error_subcode']) ? '/' . $e['error_subcode'] : '') . ')');
    }

    private function errShort(array $res): string
    {
        return 'code ' . ($res['error']['code'] ?? '?');
    }

    private function humanDelay(int $minutes): string
    {
        return $minutes >= 1440 ? round($minutes / 1440, 1) . 'd' : ($minutes >= 60 ? round($minutes / 60, 1) . 'h' : $minutes . 'm');
    }

    private function uae(string $time): string
    {
        return Carbon::parse($time)->setTimezone('Asia/Dubai')->toDateTimeString();
    }

    /** Count webhook outcomes in laravel.log by form / integration. */
    private function scanLogs(): ?array
    {
        $paths = glob(storage_path('logs/laravel*.log')) ?: [];
        if ($paths === []) {
            return null;
        }
        $stats = ['detected' => [], 'no_integration' => [], 'store_errors' => []];
        foreach ($paths as $path) {
            if (!($fh = fopen($path, 'r'))) {
                continue;
            }
            $this->scanLogFile($fh, $stats);
            fclose($fh);
        }
        return $stats;
    }

    private function scanLogFile($fh, array &$stats): void
    {
        // Read in 64 KB chunks: stack traces make some log lines huge (memory exhaustion otherwise).
        while (($line = fgets($fh, 65536)) !== false) {
            if (str_contains($line, 'New lead detected') && preg_match('/"form_id":"([^"]+)"/', $line, $m)) {
                $stats['detected'][$m[1]] = ($stats['detected'][$m[1]] ?? 0) + 1;
            } elseif (str_contains($line, 'No active integration found') && preg_match('/"form_id":"([^"]+)"/', $line, $m)) {
                $stats['no_integration'][$m[1]] = ($stats['no_integration'][$m[1]] ?? 0) + 1;
            } elseif (str_contains($line, 'Error fetching/storing lead') && preg_match('/"integration_id":(\d+)/', $line, $m)) {
                $stats['store_errors'][(int) $m[1]][] = mb_strimwidth(trim($line), 0, 300, '…');
            }
        }
    }
}
