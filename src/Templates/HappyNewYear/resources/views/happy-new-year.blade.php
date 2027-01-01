{{-- A greeting for the new year, with a large picture. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Hello, new year!</mj-title>
        <mj-preview>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text align="center" color="var(--theme-text)" font-size="16px" line-height="28px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: inherit; text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#f3f6fa">
        {{-- Logo --}}
        <mj-section background-color="var(--theme-primary)">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/happy-new-year/logo.png') }}" width="80px" />
            </mj-column>
        </mj-section>

        {{-- Greeting --}}
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-image
                    alt="Fireworks above a city"
                    src="{{ asset('images/mail/happy-new-year/fireworks.png') }}"
                />
                <mj-text color="var(--theme-primary)" font-size="36px" font-weight="bold" line-height="44px">
                    Hello, new year!
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Message --}}
        <mj-section background-color="#ffffff" padding="0 0 30px">
            <mj-column>
                <mj-text padding="0 25px">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore
                    et dolore.
                </mj-text>
                <mj-text color="var(--theme-accent)" font-size="18px" font-style="italic" font-weight="bold">
                    Everyone at Acme
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Sender --}}
        <mj-section background-color="var(--theme-primary)">
            <mj-column>
                <mj-text color="#ffffff" font-size="14px" line-height="22px">
                    Sent by <a class="link" href="https://example.com"><strong>Acme</strong></a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section>
            <mj-column>
                <mj-text font-size="12px" line-height="22px" padding="0 20px">
                    You receive this email as a customer of Acme.
                    <a class="link" href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
