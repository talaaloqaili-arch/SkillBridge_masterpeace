<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExchangeRequest;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\SkillListing;
use App\Models\UserSkillListing;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class ExchangeController extends Controller
{
    private const WITH = ['listing.skill', 'requester', 'recipient', 'offeredSkill', 'payment'];

    public function __construct(private ExchangeService $exchanges) {}

    /** Exchange Requests: pending incoming + outgoing. */
    public function requests(Request $request)
    {
        $user = $request->user();

        return view('dashboard.exchanges.requests', [
            'incoming' => $user->receivedExchanges()->where('status', Exchange::PENDING)->with(self::WITH)
                ->latest()->paginate(10, ['*'], 'incoming_page')->withQueryString(),
            'outgoing' => $user->sentExchanges()->where('status', Exchange::PENDING)->with(self::WITH)
                ->latest()->paginate(10, ['*'], 'outgoing_page')->withQueryString(),
        ]);
    }

    /** Active Exchanges, plus history (completed / rejected / cancelled). */
    public function active(Request $request)
    {
        $user = $request->user();

        return view('dashboard.exchanges.active', [
            'active' => $user->exchanges()->where('status', Exchange::ACTIVE)->with(self::WITH)
                ->withCount(['sessions as upcoming_count' => fn ($q) => $q
                    ->whereIn('status', [ExchangeSession::PENDING, ExchangeSession::ACCEPTED])
                    ->where('scheduled_at', '>=', now())])
                ->latest('started_at')->paginate(10, ['*'], 'active_page')->withQueryString(),
            'history' => $user->exchanges()->whereIn('status', [Exchange::COMPLETED, Exchange::REJECTED, Exchange::CANCELLED])
                ->with(self::WITH)->latest('updated_at')->paginate(20, ['*'], 'history_page')->withQueryString(),
        ]);
    }

    public function show(Request $request, Exchange $exchange)
    {
        $this->authorize('view', $exchange);
        $me = $request->user();
        if (! $exchange->isParticipant($me)) {
            return redirect()->route('admin.exchanges.show', $exchange);
        }

        $exchange->load([...self::WITH, 'sessions.skill', 'sessions.creditRequest', 'sessions.teacher', 'sessions.learner', 'sessions.requestedBy', 'reviews', 'payment']);
        $exchange->sessions->each->setRelation('exchange', $exchange); // used by ExchangeSessionPolicy
        $partner = $exchange->otherParticipant($me);
        $teacherSkills = UserSkillListing::query()
            ->with('skill')
            ->where('user_id', $partner->id)
            ->active()
            ->offering()
            ->orderBy('skill_id')
            ->get()
            ->unique('skill_id')
            ->values();

        return view('dashboard.exchanges.show', [
            'exchange' => $exchange,
            'partner' => $partner,
            'myReview' => $exchange->reviews->firstWhere('reviewer_id', $me->id),
            'theirReview' => $exchange->reviews->firstWhere('reviewee_id', $me->id),
            'skills' => $teacherSkills,
            'unread' => $exchange->messages()->where('sender_id', '!=', $me->id)->whereNull('read_at')->count(),
            'messageCount' => $exchange->messages()->count(),
        ]);
    }

    public function store(StoreExchangeRequest $request, SkillListing $listing)
    {
        $exchange = $this->exchanges->request($request->user(), $listing, $request->validated());

        return redirect()->route('exchanges.show', $exchange)
            ->with('success', 'Exchange request sent to '.$exchange->recipient->name.'.');
    }

    public function accept(Exchange $exchange)
    {
        $this->authorize('respond', $exchange);
        $this->exchanges->accept($exchange);

        return redirect()->route('exchanges.show', $exchange)
            ->with('success', 'Request accepted — the exchange is now active. Schedule your first session!');
    }

    public function reject(Exchange $exchange)
    {
        $this->authorize('respond', $exchange);
        $this->exchanges->reject($exchange);

        return redirect()->route('exchanges.requests')->with('success', 'Request declined.');
    }

    public function complete(Request $request, Exchange $exchange)
    {
        $this->authorize('complete', $exchange);
        $this->exchanges->complete($exchange, $request->user());

        return redirect()->route('exchanges.show', $exchange)->with('success', 'Exchange completed. You can now leave a review.');
    }

    public function cancel(Request $request, Exchange $exchange)
    {
        $this->authorize('cancel', $exchange);
        $this->exchanges->cancel($exchange, $request->user());

        return redirect()->route('exchanges.show', $exchange)->with('success', 'Exchange cancelled.');
    }
}
