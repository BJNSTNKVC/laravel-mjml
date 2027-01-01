{{-- A menu, a grid of products with prices, and services. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Forty new plants in our store</mj-title>
        <mj-preview>From a cactus for your desk to a whole garden in a jar.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="#43213f" font-size="15px" line-height="1.5" />
            <mj-image padding="0" />
            <mj-button
                background-color="#1f6b4a"
                border-radius="20px"
                color="#ffffff"
                font-size="14px"
                font-weight="bold"
                inner-padding="10px 20px"
                padding="10px 25px 20px"
            />
            <mj-navbar-link color="#43213f" font-size="15px" padding="12px" text-transform="none" />
            <mj-class name="title" font-size="26px" font-weight="bold" line-height="1.25" />
            <mj-class name="light" color="#ffffff" />
            <mj-class name="name" align="center" font-size="16px" font-weight="bold" padding="12px 10px 0" />
            <mj-class name="note" align="center" font-size="14px" padding="2px 20px 0" />
            <mj-class
                name="price"
                align="center"
                color="#1f6b4a"
                font-size="18px"
                font-weight="bold"
                padding="4px 10px 0"
            />
            <mj-class name="amount" font-size="22px" padding="0 25px" />
            <mj-class name="small" align="center" font-size="12px" padding="0 25px 4px" />
        </mj-attributes>
        <mj-style inline="inline">
            .plain a { color: #ffffff; text-decoration: none; }
            .link a { color: #43213f; text-decoration: underline; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#f7eef0">
        {{-- Logo and menu --}}
        <mj-section background-color="#ffffff" padding="12px 0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/logo.png') }}"
                    width="140px"
                />
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-navbar hamburger="hamburger" ico-color="#1f6b4a">
                    <mj-navbar-link href="https://example.com">Plants</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Pots</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Plant care</mj-navbar-link>
                </mj-navbar>
            </mj-column>
        </mj-section>

        {{-- Banner --}}
        <mj-section background-color="#1f6b4a" padding="0">
            <mj-column padding="20px 0 10px" vertical-align="middle" width="33.3333%">
                <mj-text mj-class="title light">Bring the outside in</mj-text>
                <mj-text mj-class="light">
                    Forty plants moved in this week. Some fit on a desk, some need a corner.
                </mj-text>
                <mj-button align="left" background-color="#f7c6d0" color="#43213f" href="https://example.com">
                    Meet them
                </mj-button>
            </mj-column>
            <mj-column vertical-align="bottom" width="66.6667%">
                <mj-image
                    alt="Greenhouse full of potted plants"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/greenhouse.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Promise --}}
        <mj-section background-color="#43213f" padding="8px 0">
            <mj-group>
                <mj-column vertical-align="middle" width="25%">
                    <mj-image
                        alt=""
                        padding="8px 0"
                        src="{{ asset('images/mail/online-store/heart.png') }}"
                        width="48px"
                    />
                </mj-column>
                <mj-column vertical-align="middle" width="75%">
                    <mj-text font-size="18px" mj-class="light">
                        Arrived with droopy leaves?
                        <span style="color: #f7c6d0; font-weight: bold;">We replace it.</span>
                    </mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Products, three in a row --}}
        <mj-section background-color="#ffffff" padding="32px 0 8px">
            <mj-column>
                <mj-image
                    alt="Round cactus with a pink flower"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/cactus.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">Barrel cactus</mj-text>
                <mj-text mj-class="note">Water once a month</mj-text>
                <mj-text mj-class="price">$9</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
            <mj-column>
                <mj-image
                    alt="Monstera with large, split leaves"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/monstera.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">Monstera</mj-text>
                <mj-text mj-class="note">Grows a leaf a month</mj-text>
                <mj-text mj-class="price">$34</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
            <mj-column>
                <mj-image
                    alt="Snake plant in a yellow pot"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/snake-plant.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">Snake plant</mj-text>
                <mj-text mj-class="note">Happy in the shade</mj-text>
                <mj-text mj-class="price">$22</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
        </mj-section>
        <mj-section background-color="#ffffff" padding="8px 0 24px">
            <mj-column>
                <mj-image
                    alt="Plant with round leaves in a blue pot"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/coin-plant.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">Coin plant</mj-text>
                <mj-text mj-class="note">Shares its seedlings</mj-text>
                <mj-text mj-class="price">$14</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
            <mj-column>
                <mj-image
                    alt="Hanging plant with leaves like beads"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/string-of-pearls.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">String of pearls</mj-text>
                <mj-text mj-class="note">Hangs in the sun</mj-text>
                <mj-text mj-class="price">$19</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
            <mj-column>
                <mj-image
                    alt="Blue watering can"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/watering-can.png') }}"
                    width="150px"
                />
                <mj-text mj-class="name">Watering can</mj-text>
                <mj-text mj-class="note">Holds two liters</mj-text>
                <mj-text mj-class="price">$27</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
        </mj-section>

        {{-- Featured products --}}
        <mj-section background-color="#f7c6d0" padding="0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Glass jar with ferns, moss and two mushrooms"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/terrarium.png') }}"
                />
            </mj-column>
            <mj-column padding="24px 0 12px" vertical-align="middle">
                <mj-text mj-class="title">Garden in a jar</mj-text>
                <mj-text mj-class="amount">$48</mj-text>
                <mj-text>
                    It makes its own rain. Open the lid twice a year, and leave the rest to the moss.
                </mj-text>
                <mj-button align="left" background-color="#43213f" href="https://example.com">Look inside</mj-button>
            </mj-column>
        </mj-section>
        <mj-section background-color="#43213f" direction="rtl" padding="0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Pink orchid on a windowsill at night"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/orchid.png') }}"
                />
            </mj-column>
            <mj-column padding="24px 0 12px" vertical-align="middle">
                <mj-text mj-class="title light">Midnight orchid</mj-text>
                <mj-text mj-class="amount light">$62</mj-text>
                <mj-text mj-class="light">
                    Flowers for three months, then rests until a cool window wakes it.
                </mj-text>
                <mj-button align="left" background-color="#f7c6d0" color="#43213f" href="https://example.com">
                    See it bloom
                </mj-button>
            </mj-column>
        </mj-section>

        {{-- Collection --}}
        <mj-section background-color="#1f6b4a" padding="16px 0">
            <mj-column>
                <mj-text align="center" mj-class="title light" padding="10px 25px 0">Room for roots</mj-text>
                <mj-text align="center" mj-class="light" padding="4px 25px 10px">
                    Pots and tools from our own workshop
                </mj-text>
            </mj-column>
        </mj-section>
        <mj-section background-color="#ffffff" padding="24px 0 16px">
            <mj-column>
                <mj-image
                    alt="Three pots, in purple, blue and yellow"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/pots.png') }}"
                    width="220px"
                />
                <mj-text mj-class="name">Stoneware pots</mj-text>
                <mj-text mj-class="note">Three sizes that stack</mj-text>
                <mj-text mj-class="price">$38</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
            <mj-column>
                <mj-image
                    alt="Brass mister spraying water"
                    href="https://example.com"
                    src="{{ asset('images/mail/online-store/mister.png') }}"
                    width="220px"
                />
                <mj-text mj-class="name">Brass mister</mj-text>
                <mj-text mj-class="note">A fine fog for ferns</mj-text>
                <mj-text mj-class="price">$16</mj-text>
                <mj-button href="https://example.com">Add to basket</mj-button>
            </mj-column>
        </mj-section>

        {{-- Services --}}
        <mj-section background-color="#43213f" padding="32px 0 16px">
            <mj-column padding="0 0 16px">
                <mj-image alt="" src="{{ asset('images/mail/online-store/doctor.png') }}" width="80px" />
                <mj-text mj-class="name light">Plant doctor</mj-text>
                <mj-text mj-class="note light">Send a photo of a sick leaf, and we write back.</mj-text>
            </mj-column>
            <mj-column padding="0 0 16px">
                <mj-image alt="" src="{{ asset('images/mail/online-store/returns.png') }}" width="80px" />
                <mj-text mj-class="name light">Old pots back</mj-text>
                <mj-text mj-class="note light">Bring in empty ones and we replant them.</mj-text>
            </mj-column>
            <mj-column padding="0 0 16px">
                <mj-image alt="" src="{{ asset('images/mail/online-store/care-card.png') }}" width="80px" />
                <mj-text mj-class="name light">Care cards</mj-text>
                <mj-text mj-class="note light">Light and water, plant by plant.</mj-text>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section background-color="#1f6b4a" padding="16px 0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    padding="10px 25px"
                    src="{{ asset('images/mail/online-store/logo-white.png') }}"
                    width="128px"
                />
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-text align="center" css-class="plain" font-size="14px">
                    <a href="https://example.com">Visit the greenhouse</a>
                </mj-text>
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-social icon-size="24px" inner-padding="6px">
                    <mj-social-element
                        alt="Instagram"
                        background-color="transparent"
                        href="https://example.com"
                        name="instagram"
                    />
                    <mj-social-element
                        alt="Pinterest"
                        background-color="transparent"
                        href="https://example.com"
                        name="pinterest-noshare"
                    />
                    <mj-social-element
                        alt="YouTube"
                        background-color="transparent"
                        href="https://example.com"
                        name="youtube"
                    />
                </mj-social>
            </mj-column>
        </mj-section>

        {{-- Address --}}
        <mj-section padding="20px 0">
            <mj-column>
                <mj-text mj-class="small">You asked us to write when new plants arrive.</mj-text>
                <mj-text mj-class="small">Acme, 123 Example Street, Example City</mj-text>
                <mj-text css-class="link" mj-class="small"><a href="https://example.com">Unsubscribe</a></mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
