<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use App\Models\User;
use Carbon\Carbon;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = Activity::with('causer')->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->causer_id);
        }

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }

        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ]);
        }

        $logs = $query->paginate(15)->withQueryString();
        $users = User::orderBy('name', 'asc')->get();

        // Get distinct log names for filter dropdown
        $logNames = Activity::select('log_name')
            ->distinct()
            ->pluck('log_name')
            ->filter()
            ->values();

        return view('audit-logs.index', compact('logs', 'users', 'logNames'));
    }
}
