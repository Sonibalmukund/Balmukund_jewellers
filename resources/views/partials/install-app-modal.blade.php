<div class="modal fade" id="installAppModal" tabindex="-1" aria-labelledby="installAppTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><div><span class="section-kicker">Mobile app</span><h2 class="modal-title h5" id="installAppTitle">Install Balmukund Jewellers</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <div class="alert alert-warning d-none" data-install-secure-warning>
                Installation requires an HTTPS website. The current local URL can be used for computer testing, but the phone should open the live HTTPS domain.
            </div>
            <div class="text-center mb-4">
                <canvas data-qr-value="{{ url('/') }}" data-qr-size="150" aria-label="Mobile app website QR code"></canvas>
                <strong class="d-block mt-2">Scan on your phone</strong>
                <small class="text-secondary">Open the same secure website used on the computer.</small>
            </div>
            <div data-install-android>
                <h3 class="h6">Android · Chrome</h3>
                <ol class="small text-secondary"><li>Open the Balmukund website in Chrome.</li><li>Sign in with the same admin account.</li><li>Tap <strong>Install app</strong>, or Chrome menu <strong>⋮ → Add to Home screen</strong>.</li><li>Open the new Balmukund icon from the home screen.</li></ol>
            </div>
            <div data-install-ios>
                <h3 class="h6">iPhone · Safari</h3>
                <ol class="small text-secondary"><li>Open the Balmukund website in Safari.</li><li>Tap the Safari <strong>Share</strong> button.</li><li>Choose <strong>Add to Home Screen</strong>.</li><li>Tap <strong>Add</strong>, then open the Balmukund icon.</li></ol>
            </div>
            <div class="alert alert-info mb-0"><strong>Internet is required for business records.</strong> The installed app uses the same live database as the computer, so bills, orders and payments remain synchronized.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-copy-app-link>Copy website link</button><button type="button" class="btn btn-gold" data-bs-dismiss="modal">Done</button></div>
    </div></div>
</div>
