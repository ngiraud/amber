<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Session\DeleteSession;
use App\Actions\Session\EditManualSession;
use App\Actions\Session\LogPastSession;
use App\Actions\Session\UpdateSession;
use App\Data\SessionData;
use App\Data\TimeRange;
use App\Http\Requests\Session\StoreSessionRequest;
use App\Http\Requests\Session\UpdateSessionRequest;
use App\Http\Resources\SessionResource;
use App\Models\Project;
use App\Models\Session;
use App\ViewModels\EventsViewModel;
use App\ViewModels\GlobalSessionStatsViewModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('session/Index', [
            'sessions' => Inertia::scroll(
                SessionResource::collection(
                    Session::with('project.client')->latest('started_at')->cursorPaginate()
                )
            ),
            'session_stats' => Inertia::defer(fn () => new GlobalSessionStatsViewModel),
        ]);
    }

    public function show(Session $session, EventsViewModel $eventsViewModel): Response
    {
        return Inertia::render('session/Show', [
            'session' => fn () => SessionResource::make($session->load('project.client')),
            'backUrl' => url()->previous(route('sessions.index')),
            $eventsViewModel,
        ]);
    }

    public function store(StoreSessionRequest $request, LogPastSession $action): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));

        $range = $request->getTimeRange();

        $sessions = $action->handle($project, $range, $request->validated('description'), $request->validated('notes'));

        $this->flashAdjustedRanges($range, $sessions);

        return back();
    }

    public function updateManual(StoreSessionRequest $request, Session $session, EditManualSession $action): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));

        $range = $request->getTimeRange();

        $sessions = $action->handle($session, $project, $range, $request->validated('description'), $request->validated('notes'));

        $this->flashAdjustedRanges($range, $sessions);

        return back();
    }

    public function update(UpdateSessionRequest $request, Session $session, UpdateSession $action): RedirectResponse
    {
        $action->handle($session, SessionData::fromArray($request->validated()));

        return back();
    }

    public function destroy(Session $session, DeleteSession $action): RedirectResponse
    {
        $action->handle($session);

        return back();
    }

    /**
     * Tell the user when the logged times differ from the requested ones.
     *
     * @param  Collection<int, Session>  $sessions
     */
    private function flashAdjustedRanges(TimeRange $requested, Collection $sessions): void
    {
        $ranges = $sessions->map(fn (Session $session): TimeRange => $session->timeRange());

        if ($ranges->containsOneItem() && $ranges->first()->isSameMinutes($requested)) {
            return;
        }

        Inertia::flash('success', __('app.session.adjusted', [
            'ranges' => $ranges->map(fn (TimeRange $range): string => $range->format())->implode(', '),
        ]));
    }
}
