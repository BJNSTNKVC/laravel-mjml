{{-- The opening of a new location, with its address and hours. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Our new bakery opens on 4 May</mj-title>
        <mj-preview>Come by on the first day and taste what is in the oven.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="16px" line-height="1.5" />
            <mj-button
                border-radius="4px"
                color="#ffffff"
                font-size="17px"
                font-weight="bold"
                inner-padding="12px 24px"
                padding="8px 0"
                width="280px"
            />
            <mj-class
                name="place"
                align="center"
                font-weight="bold"
                letter-spacing="1px"
                line-height="1.6"
                text-transform="uppercase"
            />
            <mj-class name="title" color="var(--theme-primary)" font-size="22px" font-weight="bold" line-height="1.3" />
            <mj-class
                name="label"
                color="var(--theme-primary)"
                font-size="14px"
                font-weight="bold"
                padding-bottom="0"
            />
            <mj-class name="small" align="center" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            .card { box-shadow: 0 4px 12px rgba(30, 58, 95, 0.2); }
            .link a { color: var(--theme-accent); text-decoration: underline; }
            .footer a { color: var(--theme-text); text-decoration: underline; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Header --}}
        <mj-section background-color="var(--theme-primary)" full-width="full-width" padding="24px 0 0">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/location-opening/logo.png') }}" width="128px" />
                <mj-text color="#ffffff" mj-class="place" padding-top="24px">Example City</mj-text>
                <mj-divider border-color="#fbd38d" border-width="2px" padding="0" width="24px" />
                <mj-text color="#fbd38d" font-size="13px" mj-class="place" padding-bottom="24px">
                    123 Example Street<br />
                    Next to the library
                </mj-text>
                <mj-image
                    alt="Scissors about to cut a ribbon with a bow"
                    container-background-color="#fbd38d"
                    padding="0"
                    src="{{ asset('images/mail/location-opening/ribbon-top.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Rest of the picture --}}
        <mj-section background-color="#fbd38d" padding="0 0 32px">
            <mj-column>
                <mj-image alt="" padding="0" src="{{ asset('images/mail/location-opening/ribbon-bottom.png') }}" />
                <mj-text
                    align="center"
                    color="var(--theme-primary)"
                    font-size="32px"
                    font-weight="bold"
                    line-height="1.2"
                >
                    Fresh bread,<br />
                    now closer to you
                </mj-text>
            </mj-column>
        </mj-section>

        <mj-wrapper background-color="#ffffff" css-class="card" padding="16px 0">
            {{-- Invitation --}}
            <mj-section padding="16px 15px">
                <mj-column>
                    <mj-text mj-class="title">Doors open on 4 May</mj-text>
                    <mj-text>Hello John,</mj-text>
                    <mj-text>
                        Our new bakery is almost ready. Ut enim ad minim veniam, quis nostrud exercitation ullamco
                        laboris nisi ut aliquip. Be there on the first day to:
                    </mj-text>
                    <mj-text>
                        <ul style="margin: 0; padding-left: 24px;">
                            <li style="padding-bottom: 12px;">
                                <strong>Taste everything.</strong> Duis aute irure dolor in reprehenderit in voluptate
                                velit esse cillum.
                            </li>
                            <li style="padding-bottom: 12px;">
                                <strong>Meet the bakers.</strong> Excepteur sint occaecat cupidatat.
                            </li>
                            <li>
                                <strong>Take a loaf home.</strong> Sunt in culpa qui officia deserunt mollit anim id est
                                laborum.
                            </li>
                        </ul>
                    </mj-text>
                    <mj-text css-class="link">
                        Curious already? <a href="https://example.com">See what we bake</a> before you visit.
                    </mj-text>
                </mj-column>
            </mj-section>

            {{-- Buttons --}}
            <mj-section padding="0 15px 16px">
                <mj-column>
                    <mj-button background-color="var(--theme-accent)" href="https://example.com">
                        Join the first day
                    </mj-button>
                    <mj-button background-color="var(--theme-primary)" href="https://example.com">
                        Order a cake
                    </mj-button>
                </mj-column>
            </mj-section>

            {{-- Pictures --}}
            <mj-section padding="0 15px">
                <mj-column>
                    <mj-text css-class="link">
                        Nemo enim ipsam voluptatem quia voluptas sit aspernatur.<br />
                        Too far away? <a href="https://example.com">See all bakeries</a>.
                    </mj-text>
                </mj-column>
            </mj-section>
            <mj-section padding="8px 15px">
                <mj-column>
                    <mj-image
                        alt="Basket full of bread"
                        fluid-on-mobile="true"
                        src="{{ asset('images/mail/location-opening/bread.png') }}"
                    />
                </mj-column>
                <mj-column>
                    <mj-image
                        alt="Cake with cherries on a stand"
                        fluid-on-mobile="true"
                        src="{{ asset('images/mail/location-opening/cake.png') }}"
                    />
                </mj-column>
            </mj-section>

            {{-- Address and hours --}}
            <mj-section padding="8px 15px 0">
                <mj-column>
                    <mj-divider border-color="#dbe3ee" border-width="1px" />
                    <mj-text mj-class="title" padding-bottom="0" padding-top="24px">How to find us</mj-text>
                    <mj-text>Just follow the smell of warm bread.</mj-text>
                </mj-column>
            </mj-section>
            <mj-section padding="0 15px 8px">
                <mj-column>
                    <mj-text mj-class="label">Where</mj-text>
                    <mj-text font-size="14px" padding-top="0">
                        123 Example Street<br />
                        Example City
                    </mj-text>
                </mj-column>
                <mj-column>
                    <mj-text mj-class="label">When</mj-text>
                    <mj-text font-size="14px" padding-top="0">
                        Weekdays from 7:00 to 18:00<br />
                        Saturdays from 8:00 to 14:00
                    </mj-text>
                </mj-column>
            </mj-section>

            {{-- Map --}}
            <mj-section padding="0 15px 8px">
                <mj-column>
                    <mj-image
                        alt="Map with a pin on the new bakery"
                        href="https://example.com"
                        src="{{ asset('images/mail/location-opening/map.png') }}"
                    />
                </mj-column>
            </mj-section>
        </mj-wrapper>

        {{-- Social networks --}}
        <mj-section padding="32px 0 8px">
            <mj-column>
                <mj-social icon-size="28px" padding="0">
                    <mj-social-element
                        alt="Facebook"
                        background-color="var(--theme-primary)"
                        href="https://example.com"
                        name="facebook-noshare"
                    />
                    <mj-social-element
                        alt="Instagram"
                        background-color="var(--theme-primary)"
                        href="https://example.com"
                        name="instagram"
                    />
                    <mj-social-element
                        alt="X"
                        background-color="var(--theme-primary)"
                        href="https://example.com"
                        name="x-noshare"
                    />
                </mj-social>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="0 0 24px">
            <mj-column>
                <mj-text css-class="footer" mj-class="small">
                    <strong><a href="https://example.com">Open this email online</a></strong>
                </mj-text>
                <mj-text mj-class="small">
                    You get this email because you bought something at one of our bakeries.<br />
                    Acme, 123 Example Street, Example City
                </mj-text>
                <mj-text css-class="footer" mj-class="small">
                    <a href="https://example.com">How we use your data</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a
                        href="https://example.com"
                        >Unsubscribe</a
                    >
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
