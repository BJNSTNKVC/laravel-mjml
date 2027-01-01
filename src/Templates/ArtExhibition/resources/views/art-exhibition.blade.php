{{-- An invitation to an exhibition, with its place and hours. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Shape and Shadow, from 2 June</mj-title>
        <mj-preview>Forty works by twelve artists, on show for four weeks.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-primary)" font-size="16px" line-height="1.5" padding="0" />
            <mj-image align="left" padding="0" />
            <mj-class
                name="title"
                color="var(--theme-accent)"
                font-family="Georgia, serif"
                font-size="34px"
                line-height="1.2"
                padding-bottom="24px"
            />
            <mj-class name="small" color="#ffffff" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link a { color: var(--theme-accent); text-decoration: underline; }
            .link-dark a { color: var(--theme-primary); text-decoration: underline; }
            .link-light a { color: #fbd38d; text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Link to the email online --}}
        <mj-section background-color="var(--theme-primary)" border-bottom="4px solid #fbd38d" padding="14px 30px">
            <mj-column>
                <mj-text css-class="link-light" mj-class="small">
                    Pictures not showing? <a href="https://example.com">Open the web version</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Exhibition --}}
        <mj-section background-color="#ffffff" padding="48px 30px">
            <mj-column>
                <mj-text
                    color="var(--theme-accent)"
                    font-size="18px"
                    font-weight="bold"
                    letter-spacing="1px"
                    padding-bottom="8px"
                >
                    2 to 30 June
                </mj-text>
                <mj-text font-family="Georgia, serif" font-size="42px" line-height="1.1" padding-bottom="32px">
                    Shape and Shadow
                </mj-text>
                <mj-text font-size="14px" padding-bottom="8px">On show at</mj-text>
                <mj-image
                    alt="Acme"
                    padding-bottom="32px"
                    src="{{ asset('images/mail/art-exhibition/logo.png') }}"
                    width="140px"
                />
                <mj-text css-class="link">
                    Forty paintings and sculptures, all made from a few simple forms. Ut enim ad minim veniam, quis
                    nostrud. <a href="https://example.com">Meet the artists</a> before you come.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Quote --}}
        <mj-section background-color="var(--theme-accent)" padding="0 30px 40px">
            <mj-column>
                <mj-image
                    alt=""
                    padding-bottom="32px"
                    src="{{ asset('images/mail/art-exhibition/tiles.png') }}"
                    width="240px"
                />
                <mj-text color="#ffffff" font-family="Georgia, serif" font-size="24px" line-height="1.4">
                    “Stand still for a minute, and even a plain circle tells you something.”
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Place and hours --}}
        <mj-section background-color="#ffffff" padding="48px 30px">
            <mj-column>
                <mj-text mj-class="title">Where and when</mj-text>
                <mj-text css-class="link" padding-bottom="16px">
                    <strong>Acme Gallery</strong><br />
                    123 Example Street, Example City<br />
                    <a href="https://example.com">Show the way</a>
                </mj-text>
                <mj-text>
                    <strong>Tuesday to Sunday</strong><br />
                    10:00 to 18:00, on Fridays until 21:00
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Picture --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image
                    alt="Two visitors in a gallery, in front of a large painting"
                    src="{{ asset('images/mail/art-exhibition/gallery.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Tickets --}}
        <mj-section background-color="#fbd38d" padding="0 30px 48px">
            <mj-column>
                <mj-image
                    alt=""
                    padding-bottom="32px"
                    src="{{ asset('images/mail/art-exhibition/arches.png') }}"
                    width="300px"
                />
                <mj-text mj-class="title" color="var(--theme-primary)">Look up close</mj-text>
                <mj-text css-class="link-dark" padding-bottom="32px">
                    Entry is free under 18. Duis aute irure dolor in reprehenderit in voluptate velit esse. Bringing a
                    class? <a href="https://example.com">Ask for a guide</a> to join you.
                </mj-text>
                <mj-button
                    align="left"
                    background-color="var(--theme-primary)"
                    border-radius="0"
                    color="#ffffff"
                    font-size="16px"
                    font-weight="bold"
                    href="https://example.com"
                    inner-padding="14px 40px"
                    padding="0"
                >
                    Choose a day
                </mj-button>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section background-color="var(--theme-primary)" border-bottom="4px solid #fbd38d" padding="40px 30px">
            <mj-column>
                <mj-social align="left" icon-size="24px" inner-padding="0 12px 0 0" padding="0 0 16px">
                    <mj-social-element
                        alt="Instagram"
                        background-color="transparent"
                        href="https://example.com"
                        name="instagram"
                    />
                    <mj-social-element
                        alt="YouTube"
                        background-color="transparent"
                        href="https://example.com"
                        name="youtube"
                    />
                    <mj-social-element
                        alt="Pinterest"
                        background-color="transparent"
                        href="https://example.com"
                        name="pinterest-noshare"
                    />
                </mj-social>
                <mj-text color="#ffffff" font-size="14px" padding-bottom="24px">
                    Acme, 123 Example Street, Example City
                </mj-text>
                <mj-text css-class="link-light" mj-class="small">
                    You get this email because you visited us before.<br />
                    <a href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
