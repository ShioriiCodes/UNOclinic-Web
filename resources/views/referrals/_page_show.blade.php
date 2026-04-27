@php
    use App\Models\Referral;

    /** Shared show page body (admin/staff). Expects: $area, $referral */
    $canManage  = $referral->isOpen();
    $canComplete = $canManage;
    $canFollowUp = $canManage;
    $completeRoute = "{$area}.referrals.complete";
    $followUpRoute = "{$area}.referrals.follow-up";
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.referrals.index") }}" class="page-header__back">&larr; Referrals</a>
        <h1>Referral #{{ $referral->id }}</h1>
        <p class="sub">Referred to <strong>{{ $referral->referred_to }}</strong> on {{ optional($referral->referral_date)->format('M j, Y') }} — status: <strong>{{ $referral->status_label }}</strong>.</p>
    </div>
    <div class="page-header__actions">
        @if (\Illuminate\Support\Facades\Route::has("{$area}.referrals.print-medical"))
            <a href="{{ route("{$area}.referrals.print-medical", $referral) }}"
               class="btn btn-outline"
               target="_blank"
               rel="noopener">
                Print Referral
            </a>
        @endif

        @if ($referral->visit)
            <a href="{{ route("{$area}.visits.show", $referral->visit) }}" class="btn btn-outline">View linked visit</a>
        @endif

        @if ($canComplete && \Illuminate\Support\Facades\Route::has($completeRoute))
            <form method="POST" action="{{ route($completeRoute, $referral) }}" class="inline-form"
                  data-confirm-title="Mark as completed?"
                  data-confirm-message="The referral will be closed. You can re-open it by editing the record."
                  data-confirm-confirm-label="Mark completed">
                @csrf
                <button type="submit" class="btn btn-accent">Mark completed</button>
            </form>
        @endif

        <a href="{{ route("{$area}.referrals.edit", $referral) }}" class="btn btn-primary">Edit referral</a>
    </div>
</div>

@if ($canFollowUp && \Illuminate\Support\Facades\Route::has($followUpRoute))
    {{-- Inline "Update Follow-up" — single form the admin/staff can post from the show page. --}}
    <section class="panel-card referral-followup" aria-labelledby="r-followup" style="margin-bottom:1.25rem;">
        <header class="panel-card__header">
            <div>
                <h2 id="r-followup">Schedule / update follow-up</h2>
                <p class="sub">Set a follow-up date and the referral will be marked "For follow-up".</p>
            </div>
        </header>
        <form method="POST" action="{{ route($followUpRoute, $referral) }}" class="referral-followup__form">
            @csrf
            <div class="referral-followup__grid">
                <div class="form-group">
                    <label for="followup-date">Follow-up date</label>
                    <input type="date"
                           id="followup-date"
                           name="follow_up_date"
                           value="{{ old('follow_up_date', optional($referral->follow_up_date)->format('Y-m-d') ?? '') }}"
                           min="{{ optional($referral->referral_date)->format('Y-m-d') }}"
                           class="form-control @error('follow_up_date') is-invalid @enderror"
                           required>
                    @error('follow_up_date') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group referral-followup__notes">
                    <label for="followup-notes">Notes (optional)</label>
                    <textarea id="followup-notes"
                              name="notes"
                              rows="2"
                              class="form-control @error('notes') is-invalid @enderror"
                              placeholder="Feedback from the receiving facility, next steps, etc.">{{ old('notes', $referral->notes) }}</textarea>
                    @error('notes') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="referral-followup__actions">
                <button type="submit" class="btn btn-primary">Save follow-up</button>
            </div>
        </form>
    </section>
@endif

@include('referrals._details', [
    'referral'   => $referral,
    'clientView' => false,
    'area'       => $area,
])
