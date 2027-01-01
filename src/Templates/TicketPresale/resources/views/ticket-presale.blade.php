{{-- When a presale starts, where to buy and its password. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Tickets go on sale Friday</mj-title>
        <mj-preview>Choose yours before everyone else. The password is inside.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-button background-color="var(--theme-accent)" color="#ffffff" font-size="16px" font-weight="bold" />
            <mj-class name="heading" color="var(--theme-primary)" font-size="20px" font-weight="bold" />
            <mj-class name="small" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: var(--theme-primary); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Top line --}}
        <mj-section padding="10px 0">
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
        <mj-section padding="0 0 20px">
            <mj-column vertical-align="middle" width="25%">
                <mj-image alt="Acme" src="{{ asset('images/mail/ticket-presale/logo.png') }}" width="80px" />
            </mj-column>
            <mj-column vertical-align="middle" width="75%">
                <mj-text mj-class="heading" padding-bottom="0">Consectetur adipiscing elit</mj-text>
                <mj-text>
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore
                    et dolore magna aliqua. Ut enim ad minim veniam.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Start of the presale --}}
        <mj-section background-color="#fbd38d" padding="10px 0">
            <mj-column>
                <mj-text align="center" mj-class="heading">On sale Friday at noon</mj-text>
            </mj-column>
        </mj-section>

        {{-- Tickets and password --}}
        <mj-section
            background-color="var(--theme-primary)"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/ticket-presale/fairground.png') }}"
            padding="320px 0 20px"
        >
            <mj-column>
                <mj-button href="https://example.com">Reserve your spot</mj-button>
                <mj-text align="center" color="#ffffff" font-size="16px">Your password is <strong>FERRIS</strong></mj-text>
            </mj-column>
        </mj-section>

        {{-- Extras --}}
        <mj-section>
            <mj-column vertical-align="middle" width="25%">
                <mj-image
                    alt="T-shirt"
                    padding="5px"
                    src="{{ asset('images/mail/ticket-presale/t-shirt.png') }}"
                    width="140px"
                />
            </mj-column>
            <mj-column vertical-align="middle" width="25%">
                <mj-text align="center" padding="10px 5px">Dolor sit amet<br /><strong>$24</strong></mj-text>
                <mj-button font-size="14px" href="https://example.com" padding="0 5px 10px">Shop now</mj-button>
            </mj-column>
            <mj-column vertical-align="middle" width="50%">
                <mj-image
                    alt="Campsite"
                    href="https://example.com"
                    padding="5px"
                    src="{{ asset('images/mail/ticket-presale/campsite.png') }}"
                    width="280px"
                />
            </mj-column>
        </mj-section>

        {{-- Sponsors --}}
        <mj-section padding="10px 0">
            <mj-column>
                <mj-button
                    background-color="var(--theme-primary)"
                    border-radius="0"
                    color="#fbd38d"
                    href="https://example.com"
                >
                    Meet the sponsors
                </mj-button>
            </mj-column>
        </mj-section>
        <mj-section padding="0 0 20px">
            <mj-column width="25%">
                <mj-image alt="Sponsor" src="{{ asset('images/mail/ticket-presale/sponsor.png') }}" width="95px" />
            </mj-column>
            <mj-column width="25%">
                <mj-image alt="Sponsor" src="{{ asset('images/mail/ticket-presale/sponsor.png') }}" width="95px" />
            </mj-column>
            <mj-column width="25%">
                <mj-image alt="Sponsor" src="{{ asset('images/mail/ticket-presale/sponsor.png') }}" width="95px" />
            </mj-column>
            <mj-column width="25%">
                <mj-image alt="Sponsor" src="{{ asset('images/mail/ticket-presale/sponsor.png') }}" width="95px" />
            </mj-column>
        </mj-section>

        {{-- Good to know --}}
        <mj-section background-color="#fafafa">
            <mj-column>
                <mj-text align="center" font-weight="bold" padding-bottom="0">Good to know</mj-text>
                <mj-text align="center">
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                    pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit
                    anim id est laborum.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Contact --}}
        <mj-section background-color="#fbd38d">
            <mj-column vertical-align="middle">
                <mj-text align="center" mj-class="heading" padding-bottom="0">555-0100</mj-text>
                <mj-text align="center">
                    <a class="link" href="https://example.com">How we use your data</a>
                </mj-text>
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-image alt="Acme" src="{{ asset('images/mail/ticket-presale/logo.png') }}" width="60px" />
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-social>
                    <mj-social-element alt="Facebook" href="https://example.com" name="facebook-noshare" />
                    <mj-social-element alt="X" href="https://example.com" name="x-noshare" />
                    <mj-social-element alt="Instagram" href="https://example.com" name="instagram" />
                </mj-social>
            </mj-column>
        </mj-section>

        {{-- Sender --}}
        <mj-section>
            <mj-column>
                <mj-text align="center" mj-class="small">
                    You get this email because you signed up for news from Acme.<br />
                    Acme, 8 Example Street, Example City
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
