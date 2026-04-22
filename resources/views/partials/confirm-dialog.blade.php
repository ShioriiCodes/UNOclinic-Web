{{--
    Shared confirm dialog, driven by [data-confirm] attributes anywhere in
    the page. Rendered once per authenticated layout; the JS layer clones
    labels/messages into it before showing.

    Supported trigger attributes:
      data-confirm          required, the body message
      data-confirm-title    optional, heading text (defaults to "Please confirm")
      data-confirm-ok       optional, primary button label (defaults to "Confirm")
      data-confirm-cancel   optional, cancel button label (defaults to "Cancel")
      data-confirm-tone     optional, 'primary' (default) | 'danger' | 'accent'
      data-confirm-icon     optional, 'warning' (default) | 'logout' | 'trash' | 'info'
--}}
<div class="confirm-modal" data-confirm-modal hidden aria-hidden="true">
    <div class="confirm-modal__backdrop" data-confirm-dismiss></div>

    <div class="confirm-modal__card"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirmModalTitle"
         aria-describedby="confirmModalMessage"
         tabindex="-1">
        <div class="confirm-modal__icon" data-confirm-icon-slot aria-hidden="true">
            {{-- Default: warning triangle; JS swaps this when data-confirm-icon is set --}}
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true">
                <path d="M12 3 2 21h20L12 3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <line x1="12" y1="10" x2="12" y2="14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <circle cx="12" cy="17.5" r="1" fill="currentColor"/>
            </svg>
        </div>

        <h2 class="confirm-modal__title" id="confirmModalTitle" data-confirm-title>
            Please confirm
        </h2>

        <p class="confirm-modal__message" id="confirmModalMessage" data-confirm-message>
            Are you sure you want to continue?
        </p>

        <div class="confirm-modal__actions">
            <button type="button"
                    class="confirm-modal__btn confirm-modal__btn--ghost"
                    data-confirm-cancel>
                Cancel
            </button>
            <button type="button"
                    class="confirm-modal__btn confirm-modal__btn--primary"
                    data-confirm-ok>
                Confirm
            </button>
        </div>
    </div>
</div>
