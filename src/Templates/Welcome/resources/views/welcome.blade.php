{{-- A wide image above a greeting, text and a button. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="#ffffff" font-size="15px" line-height="1.5" />
            <mj-button
                background-color="#ffffff"
                border-radius="10px"
                color="var(--theme-primary)"
                font-size="22px"
                font-weight="bold"
            />
            <mj-class name="greeting" font-size="22px" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Image --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image alt="Acme" padding="0" src="{{ asset('images/mail/welcome/balloons.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Title --}}
        <mj-section background-color="var(--theme-primary)" padding="0">
            <mj-column>
                <mj-text font-size="45px" font-weight="bold" line-height="1.2" padding="50px 25px 30px">
                    Lorem ipsum dolor
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Message --}}
        <mj-section background-color="var(--theme-primary)">
            <mj-column>
                <mj-text color="#fbd38d" mj-class="greeting">Dolor sit amet,</mj-text>
                <mj-text mj-class="greeting">Consectetur adipiscing elit.</mj-text>
                <mj-text>
                    Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis
                    nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.
                </mj-text>
                <mj-button align="left" href="https://example.com">Get started</mj-button>
                <mj-text>
                    Excepteur sint,<br />
                    Acme
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
