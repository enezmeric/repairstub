<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Repairs\AnswerPrice;
use App\Repairs\PriceAnswer;
use App\Repairs\Stage;
use App\Repairs\TrackingCode;
use App\Repairs\TrackingGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * What a customer sees with the tracking code. Nothing here may show who the customer is,
 * the serial number, the lock code, internal notes, photos or the technician.
 *
 * Nothing is validated with $request->validate(): its redirect relies on the referrer,
 * which these pages switch off.
 */
class TrackController extends Controller
{
    public function __construct(private readonly TrackingGuard $guard) {}

    public function form(): Response
    {
        return response()->view('public.track', ['code' => old('code'), 'failed' => session('track_error')]);
    }

    public function find(Request $request): Response|RedirectResponse
    {
        $input = $request->input('code');
        $input = is_string($input) ? mb_substr(trim($input), 0, 40) : '';

        if ($input === '') {
            return $this->go('track')->with('track_error', 'empty');
        }

        if ($this->guard->blocked($request->ip())) {
            return $this->limited($request);
        }

        $repair = $this->lookup($request, $input);

        return $repair
            ? $this->go('track.show', $repair)
            : $this->go('track')->with('track_error', 'not_found')->withInput(['code' => $input]);
    }

    public function show(Request $request, string $code): Response|RedirectResponse
    {
        if ($this->guard->blocked($request->ip())) {
            return $this->limited($request);
        }

        if (! $repair = $this->lookup($request, $code)) {
            return $this->unknown($code);
        }

        if ($code !== TrackingCode::format($repair->code)) {
            return $this->go('track.show', $repair);
        }

        $repair->load(['device', 'items', 'events']);

        return response()->view('public.job', ['repair' => $repair, 'steps' => $this->steps($repair)]);
    }

    /** Step one of an answer: show what is about to be said. Changes nothing. */
    public function confirm(Request $request, string $code): Response|RedirectResponse
    {
        if ($this->guard->blocked($request->ip())) {
            return $this->limited($request);
        }

        if (! $repair = $this->lookup($request, $code)) {
            return $this->unknown($code);
        }

        [$answer, $revision] = $this->given($request);

        if ($answer === null || ! $this->canAnswer($repair, $revision)) {
            return $this->refused($repair, $revision);
        }

        $repair->load(['device', 'items']);

        return response()->view('public.confirm', ['repair' => $repair, 'answer' => $answer]);
    }

    /** Step two: record it. */
    public function answer(Request $request, AnswerPrice $answerPrice, string $code): Response|RedirectResponse
    {
        if ($this->guard->blocked($request->ip())) {
            return $this->limited($request);
        }

        if (! $repair = $this->lookup($request, $code)) {
            return $this->unknown($code);
        }

        [$answer, $revision] = $this->given($request);

        if ($answer === null || ! $answerPrice($repair, $answer === 'accept', $revision)) {
            return $this->refused($repair->refresh()->load('status'), $revision);
        }

        return $this->go('track.show', $repair)->with('answered', $answer);
    }

    /** The job behind a code that still works. A miss is counted against the address. */
    private function lookup(Request $request, string $input): ?Repair
    {
        $code = TrackingCode::normalize($input);
        $repair = $code === null ? null : Repair::query()->with('status')->firstWhere('code', $code);

        if ($repair === null || $repair->trackingExpired()) {
            $this->guard->miss($request->ip());

            return null;
        }

        return $repair;
    }

    /** @return array{?string, int} "accept", "decline" or null, and the price revision looked at */
    private function given(Request $request): array
    {
        $answer = $request->input('answer');
        $revision = $request->input('price_revision');

        return [
            in_array($answer, ['accept', 'decline'], true) ? $answer : null,
            is_string($revision) && ctype_digit($revision) ? (int) $revision : -1,
        ];
    }

    private function canAnswer(Repair $repair, int $revision): bool
    {
        return ! $repair->isClosed() && $repair->price_answer === PriceAnswer::Waiting && $repair->price_revision === $revision;
    }

    /** Back to the job, saying why the answer did not count. */
    private function refused(Repair $repair, int $revision): RedirectResponse
    {
        $reason = match (true) {
            $repair->isClosed() => 'closed',
            $repair->price_revision === $revision && in_array($repair->price_answer, [PriceAnswer::Accepted, PriceAnswer::Declined], true) => 'answered',
            default => 'changed',
        };

        return $this->go('track.show', $repair)->with('refused', $reason);
    }

    private function go(string $name, ?Repair $repair = null): RedirectResponse
    {
        return redirect()->to(lroute($name, $repair ? ['code' => TrackingCode::format($repair->code)] : []));
    }

    /** One message for every code that does not work, whatever the reason. */
    private function unknown(string $code): Response
    {
        return response()->view('public.track', ['code' => mb_substr($code, 0, 40), 'failed' => 'not_found'], 404);
    }

    private function limited(Request $request): Response
    {
        $seconds = $this->guard->retryAfter($request->ip());

        return response()->view('public.limited', ['minutes' => (int) ceil($seconds / 60)], 429, ['Retry-After' => $seconds]);
    }

    /**
     * The way from hand-in to hand-over. Waiting for approval and for a part are listed only
     * for a job that is, or has been, there.
     *
     * @return list<array{stage: Stage, state: string}> state: done, now or next
     */
    private function steps(Repair $repair): array
    {
        $now = $repair->status->stage;

        if ($now === Stage::Cancelled) {
            return [];
        }

        $order = array_values(array_filter(Stage::cases(), fn (Stage $stage) => $stage !== Stage::Cancelled));
        $seen = $repair->events->where('type', 'status')->map(fn ($event) => $event->data['to']['stage'] ?? null)->all();
        $at = array_search($now, $order, true);
        $steps = [];

        foreach ($order as $index => $stage) {
            $optional = $stage === Stage::Approval || $stage === Stage::Part;

            if ($optional && $stage !== $now && ($index > $at || ! in_array($stage->value, $seen, true))) {
                continue;
            }

            $steps[] = ['stage' => $stage, 'state' => match (true) {
                $index < $at || $now === Stage::HandedOver => 'done',
                $index === $at => 'now',
                default => 'next',
            }];
        }

        return $steps;
    }
}
