{{-- Trips by kind, each with a picture, a price and a button. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Four trips got cheaper today</mj-title>
        <mj-preview>Two go where it snows, two go where it never does.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="#24305e" font-size="15px" line-height="1.5" />
            <mj-image padding="0" />
            <mj-button
                border-radius="6px"
                color="#ffffff"
                font-size="14px"
                font-weight="bold"
                inner-padding="12px 20px"
                padding="8px 20px 20px"
            />
            <mj-navbar-link
                color="#24305e"
                font-size="15px"
                font-weight="bold"
                padding="10px 20px"
                text-transform="none"
            />
            <mj-class name="small" font-size="12px" />
            <mj-class name="hero" color="#ffffff" font-size="26px" font-weight="bold" line-height="1.25" />
            <mj-class name="title" font-size="22px" font-weight="bold" line-height="1.25" padding="0 0 16px" />
            <mj-class name="trip" font-size="18px" font-weight="bold" padding="16px 20px 0" />
            <mj-class name="note" padding="2px 20px 0" />
            <mj-class name="price" font-size="18px" font-weight="bold" padding="6px 20px" />
            <mj-class name="north" container-background-color="#dcebf6" />
            <mj-class name="south" container-background-color="#fdebd3" />
            <mj-class name="service" align="center" color="#ffffff" padding="8px 25px 16px" />
            <mj-class name="contact" align="center" color="#ffffff" />
        </mj-attributes>
        <mj-style inline="inline">
            .link a { color: #24305e; text-decoration: underline; }
            .light a { color: #ffffff; text-decoration: underline; }
            .old { color: #5b6478; font-size: 15px; font-weight: normal; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#f5efe6">
        {{-- Link to view the email online --}}
        <mj-section padding="8px 0">
            <mj-group>
                <mj-column width="60%">
                    <mj-text mj-class="small">On sale until Sunday</mj-text>
                </mj-column>
                <mj-column width="40%">
                    <mj-text align="right" css-class="link" mj-class="small">
                        <a href="https://example.com">View online</a>
                    </mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Logo --}}
        <mj-section background-color="#ffffff" padding="16px 0">
            <mj-column>
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/logo.png') }}"
                    width="140px"
                />
            </mj-column>
        </mj-section>

        {{-- Menu --}}
        <mj-section background-color="#fbc56f" padding="6px 0">
            <mj-column>
                <mj-navbar hamburger="hamburger" ico-color="#24305e">
                    <mj-navbar-link href="https://example.com">North</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">South</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">By train</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Gift cards</mj-navbar-link>
                </mj-navbar>
            </mj-column>
        </mj-section>

        {{-- Banner with both kinds of trips --}}
        <mj-section
            background-color="#24305e"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/travel-deals/hero.png') }}"
            padding="20px 0"
        >
            <mj-column>
                <mj-text mj-class="hero">Cool air<br />up north</mj-text>
            </mj-column>
            <mj-column>
                <mj-text align="right" mj-class="hero" padding="212px 25px 10px">Warm sand<br />down south</mj-text>
            </mj-column>
        </mj-section>

        {{-- Trips, one column for each kind --}}
        <mj-section background-color="#ffffff" padding="32px 0 8px">
            <mj-column padding="0 25px">
                <mj-text mj-class="title">Bring a scarf</mj-text>
                <mj-image
                    alt="Glass cabins in the snow, under northern lights"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/cabins.png') }}"
                />
                <mj-text mj-class="trip north">Glass cabins</mj-text>
                <mj-text mj-class="note north">Four nights under the stars</mj-text>
                <mj-text mj-class="price north">$690 <s class="old">$820</s></mj-text>
                <mj-button align="left" background-color="#24305e" href="https://example.com" mj-class="north">
                    Pick a cabin
                </mj-button>
                <mj-spacer height="24px" />
                <mj-image
                    alt="Red ship in a fjord, next to a waterfall"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/fjord.png') }}"
                />
                <mj-text mj-class="trip north">Fjords by ship</mj-text>
                <mj-text mj-class="note north">Six days, nine harbors</mj-text>
                <mj-text mj-class="price north">$1,140 <s class="old">$1,310</s></mj-text>
                <mj-button align="left" background-color="#24305e" href="https://example.com" mj-class="north">
                    See the route
                </mj-button>
                <mj-spacer height="24px" />
            </mj-column>
            <mj-column padding="0 25px">
                <mj-text color="#a8381a" mj-class="title">Bring a sun hat</mj-text>
                <mj-image
                    alt="Two giraffes between trees at sunset"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/safari.png') }}"
                />
                <mj-text mj-class="trip south">Giraffe country</mj-text>
                <mj-text mj-class="note south">Five days with a ranger</mj-text>
                <mj-text mj-class="price south">$980 <s class="old">$1,150</s></mj-text>
                <mj-button align="left" background-color="#a8381a" href="https://example.com" mj-class="south">
                    Meet the herd
                </mj-button>
                <mj-spacer height="24px" />
                <mj-image
                    alt="Hiker in a red canyon with a stone arch and a river"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/canyon.png') }}"
                />
                <mj-text mj-class="trip south">Canyon on foot</mj-text>
                <mj-text mj-class="note south">Three days along the river</mj-text>
                <mj-text mj-class="price south">$430 <s class="old">$495</s></mj-text>
                <mj-button align="left" background-color="#a8381a" href="https://example.com" mj-class="south">
                    Plan the hike
                </mj-button>
                <mj-spacer height="24px" />
            </mj-column>
        </mj-section>

        {{-- Packing list and postcards --}}
        <mj-section background-color="#ffffff" padding="0 0 24px">
            <mj-column padding="0 25px">
                <mj-image
                    alt="Backpack, a list, a wool hat and a straw hat"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/packing-list.png') }}"
                />
                <mj-text align="center" css-class="link" padding="12px 0">
                    <strong>What goes in the bag?</strong><br />
                    <a href="https://example.com">Print our packing list</a>
                </mj-text>
            </mj-column>
            <mj-column padding="0 25px">
                <mj-image
                    alt="Postcard with a stamp, and a pencil"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/travel-deals/postcard.png') }}"
                />
                <mj-text align="center" css-class="link" padding="12px 0">
                    <strong>Just got home?</strong><br />
                    <a href="https://example.com">Tell us how it was</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Services --}}
        <mj-section background-color="#a8381a" padding="24px 0 8px">
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/travel-deals/night-train.png') }}" width="48px" />
                <mj-text mj-class="service">Night trains<br />at no extra cost</mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/travel-deals/free-changes.png') }}" width="48px" />
                <mj-text mj-class="service">New dates for free,<br />up to a week before</mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/travel-deals/local-guide.png') }}" width="48px" />
                <mj-text mj-class="service">Guides who live<br />where you go</mj-text>
            </mj-column>
        </mj-section>

        {{-- Contact --}}
        <mj-section background-color="#24305e" padding="16px 0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    padding="10px 25px"
                    src="{{ asset('images/mail/travel-deals/logo-white.png') }}"
                    width="128px"
                />
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-text css-class="light" mj-class="contact">
                    <strong>Can't decide?</strong><br />
                    <a href="https://example.com">Chat with a guide</a>
                </mj-text>
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-text css-class="light" mj-class="contact">
                    <strong>Rather write?</strong><br />
                    <a href="mailto:trips@example.com">trips@example.com</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Address --}}
        <mj-section padding="16px 0">
            <mj-column>
                <mj-text align="center" css-class="link" mj-class="small">
                    You get this email because you asked for our trips.<br />
                    Acme, 123 Example Street, Example City<br />
                    <a href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
