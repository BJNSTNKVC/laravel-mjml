{{-- A company on one page, with its features, work and a button. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-button
                background-color="var(--theme-accent)"
                border-radius="24px"
                color="#ffffff"
                font-size="14px"
                font-weight="bold"
            />
            <mj-navbar-link color="var(--theme-primary)" font-size="14px" text-transform="none" />
            <mj-class name="heading" color="var(--theme-primary)" font-size="20px" font-weight="bold" />
            <mj-class name="feature" color="var(--theme-accent)" font-size="16px" font-weight="bold" />
            <mj-class name="small" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: var(--theme-primary); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Top line --}}
        <mj-section full-width="full-width" padding="10px 0">
            <mj-group>
                <mj-column>
                    <mj-text mj-class="small">Lorem ipsum dolor sit</mj-text>
                </mj-column>
                <mj-column>
                    <mj-text align="right" mj-class="small">
                        <a class="link" href="https://example.com">View online</a>
                    </mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Header --}}
        <mj-section background-color="#ffffff" full-width="full-width" padding="10px 0">
            <mj-column vertical-align="middle" width="33.33%">
                <mj-image alt="Acme" src="{{ asset('images/mail/one-page/logo.png') }}" width="140px" />
            </mj-column>
            <mj-column vertical-align="middle" width="66.66%">
                <mj-navbar>
                    <mj-navbar-link href="https://example.com">About</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Services</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Projects</mj-navbar-link>
                </mj-navbar>
            </mj-column>
        </mj-section>

        {{-- Banner --}}
        <mj-section
            background-color="#eaf0f8"
            background-position="bottom center"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/one-page/meadow.png') }}"
            full-width="full-width"
            padding="40px 0 60px"
        >
            <mj-column>
                <mj-text align="center" color="var(--theme-primary)" font-size="30px" line-height="1.2">
                    Lorem ipsum dolor
                </mj-text>
                <mj-text align="center" color="var(--theme-primary)">
                    Consectetur adipiscing elit, sed do eiusmod
                </mj-text>
                <mj-button href="https://example.com">Sign up</mj-button>
            </mj-column>
        </mj-section>

        {{-- Features --}}
        <mj-section background-color="#ffffff" full-width="full-width">
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/one-page/light-bulb.png') }}" width="50px" />
                <mj-text align="center" mj-class="feature" padding-bottom="0">Ut enim ad minim</mj-text>
                <mj-text align="center">
                    At vero eos et accusamus et iusto odio dignissimos ducimus qui blanditiis praesentium.
                </mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/one-page/compass.png') }}" width="50px" />
                <mj-text align="center" mj-class="feature" padding-bottom="0">Quis nostrud</mj-text>
                <mj-text align="center">
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat.
                </mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/one-page/umbrella.png') }}" width="50px" />
                <mj-text align="center" mj-class="feature" padding-bottom="0">Excepteur sint</mj-text>
                <mj-text align="center">
                    Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Reasons --}}
        <mj-section background-color="var(--theme-primary)" full-width="full-width">
            <mj-column>
                <mj-text align="center" color="#ffffff" mj-class="heading">Sed ut perspiciatis unde omnis</mj-text>
                <mj-divider border-color="#ffffff" border-width="1px" padding="10px 100px" />
                <mj-text align="center" color="#dbe3ee">
                    Totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae
                    dicta sunt explicabo. Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, adipisci
                    velit, sed quia non numquam eius modi tempora incidunt ut labore et dolore magnam aliquam quaerat.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Work --}}
        <mj-section background-color="#ffffff" full-width="full-width">
            <mj-column vertical-align="middle">
                <mj-image alt="Shelf" src="{{ asset('images/mail/one-page/shelf.png') }}" />
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-text mj-class="heading" padding-bottom="0">Nemo enim ipsam voluptatem</mj-text>
                <mj-text>
                    Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id
                    est laborum. Quis autem vel eum iure reprehenderit qui in ea.
                </mj-text>
                <mj-button align="left" href="https://example.com">Learn more</mj-button>
            </mj-column>
        </mj-section>

        {{-- Sender --}}
        <mj-section full-width="full-width">
            <mj-column>
                <mj-text align="center" mj-class="small">
                    You get this email because you signed up for it.<br />
                    Acme, 123 Example Street, Example City
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
