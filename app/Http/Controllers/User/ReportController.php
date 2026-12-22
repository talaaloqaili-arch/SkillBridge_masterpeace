<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\Relation;

class ReportController extends Controller
{
    public function store(ReportRequest $request)
    {
        $data = $request->validated();
        $me = $request->user();
        $class = Relation::getMorphedModel($data['reportable_type']);
        $target = $class::findOrFail($data['reportable_id']);

        // Messages and reviews can only be reported by someone who can see them.
        if ($data['reportable_type'] === 'message') {
            abort_unless($target->exchange->isParticipant($me), 403);
        }
        if ($data['reportable_type'] === 'user' && $target->id === $me->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You cannot report yourself.'], 422);
            }

            return back()->with('error', 'You cannot report yourself.');
        }

        $alreadyPending = Report::where('reporter_id', $me->id)
            ->where('reportable_type', $data['reportable_type'])
            ->where('reportable_id', $target->id)
            ->where('status', 'pending')->exists();

        if (! $alreadyPending) {
            Report::create($data + ['reporter_id' => $me->id, 'status' => 'pending']);
        }

        $message = 'Thanks for letting us know. Our team will review this report.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }
}
