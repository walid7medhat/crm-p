<?php

namespace App\Http\Controllers\Api;

use App\Helpers\LeadHistoryHelper;
use App\Http\Controllers\Controller;
use App\Jobs\RecomputeBrokerFlagsJob;
use App\Models\BrokerKeyword;
use App\Models\Lead;
use App\Services\Leads\BrokerDetector;
use App\Services\LeadKanbanHeatCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lead Pool "Broker" flag: super_admin manages the words / email domains list,
 * super_admin, admin and the view-broker-leads permission can mark or unmark a lead by hand.
 */
class BrokerLeadController extends Controller
{
    public function keywords()
    {
        return response()->json([
            'success' => true,
            'data' => BrokerKeyword::query()->orderBy('type')->orderBy('value')->get(['id', 'type', 'value']),
        ]);
    }

    public function storeKeyword(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:'.implode(',', BrokerKeyword::TYPES),
            'value' => 'required|string|max:150',
        ]);

        $value = $data['type'] === 'domain'
            ? $this->normalizeDomain($data['value'])
            : preg_replace('/\s+/u', ' ', mb_strtolower(trim($data['value'])));

        if ($data['type'] === 'domain' && ! preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $value)) {
            return response()->json(['success' => false, 'message' => 'Enter a domain like nationwide.com or an email like ahmed@nationwide.com.'], 422);
        }
        if ($data['type'] === 'word' && mb_strlen($value) < 2) {
            return response()->json(['success' => false, 'message' => 'The word is too short.'], 422);
        }
        if (BrokerKeyword::where('type', $data['type'])->where('value', $value)->exists()) {
            return response()->json(['success' => false, 'message' => "\"{$value}\" is already in the list."], 422);
        }

        $keyword = BrokerKeyword::create([
            'type' => $data['type'],
            'value' => $value,
            'created_by' => auth()->id(),
        ]);
        RecomputeBrokerFlagsJob::dispatch();

        return response()->json(['success' => true, 'data' => $keyword->only(['id', 'type', 'value'])], 201);
    }

    public function destroyKeyword(BrokerKeyword $keyword)
    {
        $keyword->delete();
        RecomputeBrokerFlagsJob::dispatch();

        return response()->json(['success' => true]);
    }

    /**
     * Manual override. is_broker true/false pins the flag; null hands it back to
     * the automatic check. Written straight to the row: not a lead edit.
     */
    public function setLeadFlag(Request $request, int $lead)
    {
        if (! $request->user()?->canSeeBrokerLeads()) {
            return response()->json(['success' => false, 'message' => 'You do not have permission to change the broker label.'], 403);
        }

        $request->validate(['is_broker' => 'present|nullable|boolean']);
        $override = $request->input('is_broker');
        $override = $override === null ? null : (bool) $request->boolean('is_broker');

        $model = Lead::query()->findOrFail($lead);
        if (! BrokerDetector::inBrokerStage($model->stage_id)) {
            return response()->json(['success' => false, 'message' => 'The broker label is only for leads in Lead Pool, New Lead, Lost or Unqualified.'], 422);
        }
        $reason = app(BrokerDetector::class)->reason($model->getAttributes());
        $flag = $override === null ? $reason !== null : $override;
        $wasBroker = (bool) $model->is_broker;

        DB::table('leads')->where('id', $model->id)->update([
            'broker_override' => $override,
            'is_broker' => $flag,
            'broker_match' => $reason,
        ]);
        LeadKanbanHeatCache::bump();

        // Lead history: who marked / unmarked the lead as broker, and when.
        if ($wasBroker !== $flag) {
            LeadHistoryHelper::log((int) $model->id, [
                'action' => 'broker_changed',
                'old_broker' => $wasBroker,
                'new_broker' => $flag,
                'mode' => $override === null ? 'automatic' : 'manual',
                'matched' => $reason,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $model->id,
                'is_broker' => $flag,
                'broker_override' => $override,
                'broker_match' => $reason,
            ],
        ]);
    }

    private function normalizeDomain(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('#^[a-z]+://#', '', $value);
        if (str_contains($value, '@')) {
            $value = substr($value, strrpos($value, '@') + 1);
        }
        $value = preg_replace('#[/?\#].*$#', '', $value);

        return preg_replace('/^www\./', '', trim($value, ". \t"));
    }
}
