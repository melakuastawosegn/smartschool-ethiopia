<?php

namespace App\Http\Controllers\Api\V1\TechOps;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Group 8 Module 8 — Read-only cross-system audit viewer.
 * NO update or delete endpoints are ever exposed.
 */
class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $limit = min(max((int) $request->query('limit', 20), 1), 100);

        $query = DB::table('tch_audit_logs')
            ->where(fn ($q) => $q->where('school_id', $schoolId)->orWhereNull('school_id'))
            ->orderByDesc('id');

        if ($group = $request->query('group_code')) {
            $query->where('group_code', strtoupper($group));
        }
        if ($action = $request->query('action')) {
            $query->where('action', 'like', "%{$action}%");
        }
        if ($entity = $request->query('entity_type')) {
            $query->where('entity_type', $entity);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $page = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Cross-system audit logs retrieved.',
            'data'    => $page->items(),
            'meta'    => [
                'page'      => $page->currentPage(),
                'limit'     => $page->perPage(),
                'total'     => $page->total(),
                'requestId' => $request->attributes->get('request_id'),
            ],
            'error'   => null,
        ]);
    }

    public function health()
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data'    => ['status' => 'healthy', 'service' => 'smartschool-ethiopia-api'],
            'meta'    => ['requestId' => request()->header('X-Request-Id')],
            'error'   => null,
        ]);
    }

    public function ready()
    {
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'success' => $dbOk,
            'message' => $dbOk ? 'Database ready.' : 'Database unavailable.',
            'data'    => ['database' => $dbOk ? 'up' : 'down'],
            'meta'    => ['requestId' => request()->header('X-Request-Id')],
            'error'   => $dbOk ? null : ['code' => 'INTERNAL_ERROR', 'details' => new \stdClass()],
        ], $dbOk ? 200 : 503);
    }
}
