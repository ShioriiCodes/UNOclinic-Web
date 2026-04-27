{{--
    Left-column slideshow for the landing + auth pages.
    Behavior lives in public/js/app.js (auto-initializes on [data-slideshow]).
    Styling lives in public/css/style.css (.landing__showcase / .slide / etc.).
--}}
<section class="landing__showcase"
         aria-label="Feature highlights"
         aria-roledescription="carousel"
         tabindex="0">
    <div class="slides__mark" aria-hidden="true">
        <div class="logo">U</div>
        <div class="name">UNOclinic</div>
    </div>

    <div class="slides" data-slideshow data-slide-interval="5500">
        {{-- 1. Patients --}}
        <article class="slide slide--blue is-active" data-slide aria-hidden="false">
            <div class="slide__inner">
                <div class="slide__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"></path>
                    </svg>
                </div>
                <span class="slide__kicker">01 &middot; Records</span>
                <h2 class="slide__title">Patient records, organized</h2>
                <p class="slide__desc">Secure, role-based patient records with quick search and full visit history at a glance.</p>
            </div>
        </article>

        {{-- 2. Visits --}}
        <article class="slide slide--orange" data-slide aria-hidden="true">
            <div class="slide__inner">
                <div class="slide__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <line x1="16" y1="2"  x2="16" y2="6"></line>
                        <line x1="8"  y1="2"  x2="8"  y2="6"></line>
                        <line x1="3"  y1="10" x2="21" y2="10"></line>
                        <path d="M12 14v4M10 16h4"></path>
                    </svg>
                </div>
                <span class="slide__kicker">02 &middot; Workflow</span>
                <h2 class="slide__title">Log every clinic visit</h2>
                <p class="slide__desc">Walk-ins, appointments, and follow-ups &mdash; captured in seconds and tied to the patient's history.</p>
            </div>
        </article>

        {{-- 3. Certificates --}}
        <article class="slide slide--dark" data-slide aria-hidden="true">
            <div class="slide__inner">
                <div class="slide__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                        <path d="M14 3v6h6"></path>
                        <path d="M9 14l2 2 4-4"></path>
                    </svg>
                </div>
                <span class="slide__kicker">03 &middot; Approvals</span>
                <h2 class="slide__title">Medical certificates, approved</h2>
                <p class="slide__desc">Request, approve, and issue medical certificates with a clean audit trail &mdash; no download without approval.</p>
            </div>
        </article>

        {{-- 4. Referrals --}}
        <article class="slide slide--blue2" data-slide aria-hidden="true">
            <div class="slide__inner">
                <div class="slide__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M7 7h7a4 4 0 0 1 0 8H5"></path>
                        <polyline points="8 18 5 15 8 12"></polyline>
                        <circle cx="18" cy="8" r="2"></circle>
                    </svg>
                </div>
                <span class="slide__kicker">04 &middot; Coordination</span>
                <h2 class="slide__title">Refer with one click</h2>
                <p class="slide__desc">Hand off patients to partner clinics or hospitals, with attached notes and visit context.</p>
            </div>
        </article>

        {{-- 5. Inventory --}}
        <article class="slide slide--orange2" data-slide aria-hidden="true">
            <div class="slide__inner">
                <div class="slide__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 7l9-4 9 4-9 4-9-4z"></path>
                        <path d="M3 7v10l9 4 9-4V7"></path>
                        <line x1="12" y1="11" x2="12" y2="21"></line>
                    </svg>
                </div>
                <span class="slide__kicker">05 &middot; Supplies</span>
                <h2 class="slide__title">Track medicine &amp; supplies</h2>
                <p class="slide__desc">Know what's in stock, what's running low, and what's expiring &mdash; all in one place.</p>
            </div>
        </article>

        <button type="button" class="slides__arrow slides__arrow--prev" data-slide-prev aria-label="Previous slide">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 6 9 12 15 18"/></svg>
        </button>
        <button type="button" class="slides__arrow slides__arrow--next" data-slide-next aria-label="Next slide">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>
        </button>

        <div class="slides__dots" role="tablist" aria-label="Slide navigation">
            <button type="button" class="is-active" data-slide-to="0" aria-label="Go to slide 1"></button>
            <button type="button"                 data-slide-to="1" aria-label="Go to slide 2"></button>
            <button type="button"                 data-slide-to="2" aria-label="Go to slide 3"></button>
            <button type="button"                 data-slide-to="3" aria-label="Go to slide 4"></button>
            <button type="button"                 data-slide-to="4" aria-label="Go to slide 5"></button>
        </div>
    </div>
</section>
