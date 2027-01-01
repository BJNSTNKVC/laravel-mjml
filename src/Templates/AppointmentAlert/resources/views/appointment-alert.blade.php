{{-- The date of an appointment, to reschedule or cancel. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Tuesday, 1 January 2030 at 10:00.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text align="center" color="var(--theme-primary)" font-size="18px" line-height="26px" padding="0" />
            <mj-button border-radius="12px" color="#ffffff" font-size="18px" padding="0" width="100%" />
            <mj-class name="small" color="var(--theme-text)" font-size="14px" line-height="24px" />
        </mj-attributes>
        <mj-style inline="inline">
            .note { border-radius: 14px; }
            .link { color: inherit; text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Link to the online version --}}
        <mj-section padding="16px 0">
            <mj-column>
                <mj-text mj-class="small">
                    <a class="link" href="https://example.com">View in your browser</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Calendar --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image alt="Calendar" padding="0" src="{{ asset('images/mail/appointment-alert/calendar.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Appointment --}}
        <mj-section background-color="#f3f6fa" padding="30px 40px">
            <mj-column>
                <mj-text font-size="28px" font-weight="bold" line-height="34px">Lorem ipsum dolor</mj-text>
                <mj-spacer height="30px" />
                <mj-text>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-text>
                <mj-spacer height="30px" />
                <mj-text><strong>Date:</strong> Tuesday, 1 January 2030</mj-text>
                <mj-spacer height="14px" />
                <mj-text><strong>Time:</strong> 10:00</mj-text>
                <mj-spacer height="14px" />
                <mj-text><strong>Duration:</strong> 30 minutes</mj-text>
                <mj-spacer height="30px" />
                <mj-text
                    color="var(--theme-text)"
                    container-background-color="#fef3dc"
                    css-class="note"
                    padding="14px 10px"
                >
                    Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Buttons --}}
        <mj-section background-color="#f3f6fa" border-radius="0 0 30px 30px" padding="0 40px 50px">
            <mj-column width="48%">
                <mj-button background-color="var(--theme-primary)" href="https://example.com">Reschedule</mj-button>
            </mj-column>
            <mj-column width="4%">
                <mj-spacer height="20px" />
            </mj-column>
            <mj-column width="48%">
                <mj-button background-color="var(--theme-accent)" href="https://example.com">Cancel</mj-button>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="16px 0 40px">
            <mj-column>
                <mj-text mj-class="small">
                    Sent by <a class="link" href="https://example.com">Acme</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
