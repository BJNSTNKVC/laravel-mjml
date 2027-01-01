{{-- One message with a button, on a picture that fills the card. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-section padding="0" />
            <mj-text align="center" color="var(--theme-primary)" font-size="16px" line-height="24px" />
            <mj-button background-color="var(--theme-accent)" color="#ffffff" font-size="16px" font-weight="bold" />
            <mj-class name="small" color="var(--theme-text)" font-size="12px" line-height="20px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: inherit; text-decoration: underline; }
            .menu { color: inherit; text-decoration: none; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#f0f0f0">
        {{-- Text above the card --}}
        <mj-section padding="10px 0">
            <mj-column>
                <mj-text mj-class="small">Consectetur adipiscing elit, sed do eiusmod tempor</mj-text>
            </mj-column>
        </mj-section>

        {{-- Header --}}
        <mj-section background-color="#ffffff" padding="20px 20px 0">
            <mj-column width="35%">
                <mj-text align="left" font-size="20px" font-weight="bold">Acme</mj-text>
            </mj-column>
            <mj-column width="65%">
                <mj-text align="right" font-size="14px">
                    <a class="menu" href="https://example.com">Lorem</a>&nbsp; /&nbsp;
                    <a class="menu" href="https://example.com">Ipsum</a>&nbsp; /&nbsp;
                    <a class="menu" href="https://example.com">Dolor</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Title --}}
        <mj-section background-color="#ffffff" padding="30px 20px 20px">
            <mj-column>
                <mj-text font-size="32px" line-height="40px" padding="20px 40px 10px">Lorem ipsum dolor sit amet</mj-text>
                <mj-divider border-color="var(--theme-accent)" border-width="3px" padding="20px 0" width="30px" />
                <mj-text font-weight="bold">Sed do eiusmod tempor incididunt ut labore.</mj-text>
            </mj-column>
        </mj-section>

        {{-- Message --}}
        <mj-section
            background-color="#dbe3ee"
            background-position="bottom center"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/card/train.png') }}"
        >
            <mj-column>
                <mj-image alt="" padding="0" src="{{ asset('images/mail/card/point.png') }}" />
                <mj-text padding="40px 40px 0">
                    Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo
                    consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat.
                </mj-text>
                <mj-button href="https://example.com" inner-padding="15px 30px" padding="20px 25px 130px">Learn more</mj-button>
            </mj-column>
        </mj-section>

        {{-- Bottom of the card --}}
        <mj-section background-color="#ffffff" border-radius="0 0 12px 12px" padding="50px 0 0">
            <mj-column>
                <mj-image alt="" padding="0" src="{{ asset('images/mail/card/stripes.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="10px 0 20px">
            <mj-column>
                <mj-text mj-class="small">
                    Acme, 1 Lorem Street, Ipsum<br />
                    <a class="link" href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
