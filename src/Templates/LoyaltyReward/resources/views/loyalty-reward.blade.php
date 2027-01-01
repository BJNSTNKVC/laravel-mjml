{{-- A gift for a loyal customer, with a code that stands out. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text align="center" color="#ffffff" font-size="14px" line-height="22px" padding="0" />
            <mj-image padding="0" />
            <mj-class name="muted" color="#c3cfde" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: #fbd38d; text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#12263f">
        {{-- Link to the online version --}}
        <mj-section>
            <mj-column>
                <mj-text mj-class="muted">
                    <a class="link" href="https://example.com">View in your browser</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Reward --}}
        <mj-section
            background-color="#1e3a5f"
            border="1px solid #3e6391"
            border-radius="20px"
            padding="30px 40px"
        >
            <mj-column>
                <mj-image
                    alt="Acme"
                    padding-bottom="40px"
                    src="{{ asset('images/mail/loyalty-reward/logo.png') }}"
                    width="50px"
                />
                <mj-image
                    alt="Medal"
                    padding-bottom="30px"
                    src="{{ asset('images/mail/loyalty-reward/medal.png') }}"
                    width="180px"
                />
                <mj-text font-size="28px" line-height="34px" padding-bottom="30px">Thank you, John!</mj-text>
                <mj-text align="left" padding-bottom="30px">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore
                    et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut
                    aliquip ex ea commodo: <strong>free delivery</strong> on your next order.
                </mj-text>
                <mj-button
                    background-color="#12263f"
                    border="2px dashed #fbd38d"
                    border-radius="10px"
                    color="#fbd38d"
                    font-size="24px"
                    font-weight="bold"
                    inner-padding="14px 28px"
                    padding="0 0 20px"
                >
                    GOLDSTAR
                </mj-button>
                <mj-text mj-class="muted" padding-bottom="40px">Use it by 1 January 2030.</mj-text>
                <mj-social icon-size="28px" inner-padding="10px" padding="0 0 20px">
                    <mj-social-element
                        alt="Facebook"
                        background-color="transparent"
                        href="https://example.com"
                        name="facebook-noshare"
                    />
                    <mj-social-element
                        alt="X"
                        background-color="transparent"
                        href="https://example.com"
                        name="x-noshare"
                    />
                    <mj-social-element
                        alt="Instagram"
                        background-color="transparent"
                        href="https://example.com"
                        name="instagram"
                    />
                </mj-social>
                <mj-text>The Acme Team</mj-text>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section>
            <mj-column>
                <mj-text mj-class="muted" padding-bottom="8px">
                    <a class="link" href="https://example.com">Unsubscribe</a>
                </mj-text>
                <mj-text mj-class="muted">
                    Questions? <a class="link" href="https://example.com">Contact us</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
