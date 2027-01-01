{{-- A product in several colors, to flip through in the email. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Our city bike in six colors</mj-title>
        <mj-preview>Seven gears, a basket and a color for everyone.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text align="center" color="var(--theme-primary)" font-size="16px" line-height="1.6" />
            <mj-image padding="0" />
            <mj-button
                background-color="var(--theme-primary)"
                border-radius="4px"
                color="#ffffff"
                font-size="16px"
                font-weight="bold"
                inner-padding="12px 24px"
            />
            <mj-class name="title" font-family="Georgia, serif" font-size="28px" line-height="1.2" />
            <mj-class name="light" color="#ffffff" />
            <mj-class
                name="link"
                background-color="transparent"
                color="var(--theme-primary)"
                inner-padding="8px 24px"
                padding="0 25px"
                text-decoration="underline"
            />
            <mj-class name="small" font-size="12px" padding="0 25px 8px" />
        </mj-attributes>
        <mj-style inline="inline">
            .plain a { color: var(--theme-primary); text-decoration: none; }
            .link a { color: var(--theme-primary); text-decoration: underline; }
            .colors .mj-carousel-images { padding-bottom: 12px; }
            .colors .mj-carousel-image img { width: 100% !important; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Announcement --}}
        <mj-section background-color="#fbd38d" padding="0">
            <mj-column>
                <mj-text font-size="14px">Test rides all weekend, in every shop</mj-text>
            </mj-column>
        </mj-section>

        {{-- Logo --}}
        <mj-section padding="32px 0 8px">
            <mj-column>
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-carousel/logo.png') }}"
                    width="140px"
                />
            </mj-column>
        </mj-section>

        {{-- Title and message --}}
        <mj-section padding="16px 0 24px">
            <mj-column width="80%">
                <mj-text font-size="40px" mj-class="title">Take the<br />long way home</mj-text>
                <mj-text>
                    Our new city bike has seven gears, lights that never need charging, and a basket for whatever you
                    find on the way.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Product in each color --}}
        <mj-section padding="0">
            <mj-column width="91.6667%">
                <mj-carousel
                    border-radius="12px"
                    css-class="colors"
                    icon-width="32px"
                    left-icon="{{ asset('images/mail/product-carousel/previous.png') }}"
                    right-icon="{{ asset('images/mail/product-carousel/next.png') }}"
                    tb-border-radius="24px"
                    tb-hover-border-color="var(--theme-primary)"
                    tb-selected-border-color="var(--theme-primary)"
                    tb-width="44px"
                    thumbnails="supported"
                >
                    <mj-carousel-image
                        alt="City bike in blue, with a basket and a rack"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-blue.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-blue.png') }}"
                    />
                    <mj-carousel-image
                        alt="City bike in green"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-green.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-green.png') }}"
                    />
                    <mj-carousel-image
                        alt="City bike in yellow"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-yellow.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-yellow.png') }}"
                    />
                    <mj-carousel-image
                        alt="City bike in orange"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-orange.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-orange.png') }}"
                    />
                    <mj-carousel-image
                        alt="City bike in red"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-red.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-red.png') }}"
                    />
                    <mj-carousel-image
                        alt="City bike in white"
                        href="https://example.com"
                        src="{{ asset('images/mail/product-carousel/bike-white.png') }}"
                        thumbnails-src="{{ asset('images/mail/product-carousel/color-white.png') }}"
                    />
                </mj-carousel>
                <mj-text color="#64748b" font-size="14px">Blue, green, yellow, orange, red or white</mj-text>
            </mj-column>
        </mj-section>

        {{-- Links to the product --}}
        <mj-section padding="8px 0 40px">
            <mj-column>
                <mj-button href="https://example.com" mj-class="link">Find your size</mj-button>
                <mj-button href="https://example.com" mj-class="link">Book a test ride</mj-button>
            </mj-column>
        </mj-section>

        {{-- Event --}}
        <mj-section background-color="#eef2f7" padding="0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Blue bike next to a signpost, on a road through green hills"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-carousel/ride.png') }}"
                />
            </mj-column>
            <mj-column padding="24px 0" vertical-align="middle">
                <mj-text mj-class="title">Sunday rides</mj-text>
                <mj-text>
                    Once a month we cycle 20 easy kilometers together. No bike yet? Borrow one of ours.
                </mj-text>
                <mj-button color="#fbd38d" href="https://example.com">See the next route</mj-button>
            </mj-column>
        </mj-section>

        {{-- Service --}}
        <mj-section padding="40px 0 0">
            <mj-column>
                <mj-image
                    alt="Orange bike on a stand in a workshop, between tools"
                    src="{{ asset('images/mail/product-carousel/workshop.png') }}"
                />
            </mj-column>
        </mj-section>
        <mj-section background-color="var(--theme-primary)" padding="8px 0 32px">
            <mj-column width="80%">
                <mj-text mj-class="title light">The first service is free</mj-text>
                <mj-text mj-class="light">
                    After a hundred days, our mechanics tighten every bolt and set your brakes.
                </mj-text>
                <mj-button color="#ffffff" href="https://example.com" mj-class="link">How it works</mj-button>
            </mj-column>
        </mj-section>

        {{-- Shops --}}
        <mj-section padding="32px 0 8px">
            <mj-column>
                <mj-image
                    alt="Map pin"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-carousel/pin.png') }}"
                    width="72px"
                />
                <mj-text css-class="link" font-weight="bold">
                    <a href="https://example.com">Twelve shops and counting</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Other products --}}
        <mj-section padding="8px 0">
            <mj-column>
                <mj-button href="https://example.com" padding="4px" width="100%">Touring</mj-button>
            </mj-column>
            <mj-column>
                <mj-button href="https://example.com" padding="4px" width="100%">Cargo</mj-button>
            </mj-column>
            <mj-column>
                <mj-button href="https://example.com" padding="4px" width="100%">Helmets</mj-button>
            </mj-column>
        </mj-section>

        {{-- Social networks --}}
        <mj-section padding="8px 0">
            <mj-column>
                <mj-text font-weight="bold">Every bike leaves us ready to ride</mj-text>
                <mj-social icon-size="28px" inner-padding="6px">
                    <mj-social-element alt="Instagram" href="https://example.com" name="instagram" />
                    <mj-social-element alt="YouTube" href="https://example.com" name="youtube" />
                    <mj-social-element alt="Facebook" href="https://example.com" name="facebook-noshare" />
                    <mj-social-element alt="Pinterest" href="https://example.com" name="pinterest-noshare" />
                    <mj-social-element alt="Vimeo" href="https://example.com" name="vimeo" />
                </mj-social>
            </mj-column>
        </mj-section>

        {{-- Help --}}
        <mj-section padding="0 0 8px">
            <mj-group>
                <mj-column>
                    <mj-text css-class="plain" font-size="13px" font-weight="bold" padding="8px 0">
                        <a href="https://example.com">Size guide</a>
                    </mj-text>
                </mj-column>
                <mj-column>
                    <mj-text css-class="plain" font-size="13px" font-weight="bold" padding="8px 0">
                        <a href="https://example.com">Repairs</a>
                    </mj-text>
                </mj-column>
                <mj-column>
                    <mj-text css-class="plain" font-size="13px" font-weight="bold" padding="8px 0">
                        <a href="https://example.com">Contact</a>
                    </mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="8px 0 24px">
            <mj-column>
                <mj-text mj-class="small">You signed up for this email in one of our shops.</mj-text>
                <mj-text mj-class="small">Acme, 123 Example Street, Example City</mj-text>
                <mj-text css-class="link" mj-class="small"><a href="https://example.com">Unsubscribe</a></mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
