{{-- Homes for sale over large pictures, with prices and tips. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Two homes worth a visit</mj-title>
        <mj-preview>A house by the pool and a cabin in a tree, both open for visits.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="15px" line-height="1.6" padding="0" />
            <mj-image padding="0" />
            <mj-button
                background-color="var(--theme-accent)"
                border-radius="6px"
                color="#ffffff"
                font-size="15px"
                font-weight="bold"
                inner-padding="12px 24px"
                padding="0"
            />
            <mj-divider border-color="var(--theme-accent)" border-width="3px" padding="0" width="48px" />
            <mj-class
                name="title"
                align="center"
                color="var(--theme-primary)"
                font-family="Georgia, serif"
                font-size="26px"
                line-height="1.3"
            />
            <mj-class
                name="home"
                align="center"
                color="#ffffff"
                font-family="Georgia, serif"
                font-size="36px"
                line-height="1.2"
            />
            <mj-class
                name="price"
                align="center"
                color="var(--theme-primary)"
                font-size="24px"
                font-weight="bold"
                line-height="1.3"
            />
        </mj-attributes>
        <mj-style inline="inline">
            .footer a { color: var(--theme-text); text-decoration: underline; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Roof --}}
        <mj-section background-color="#ffffff" padding="0">
            <mj-column>
                <mj-image alt="" src="{{ asset('images/mail/real-estate/roof.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Title --}}
        <mj-section background-color="#ffffff" padding="36px 30px 24px">
            <mj-column>
                <mj-text color="var(--theme-primary)" font-family="Georgia, serif" font-size="34px" line-height="1.2">
                    Open house week
                </mj-text>
                <mj-spacer height="18px" />
                <mj-divider align="left" />
            </mj-column>
        </mj-section>

        {{-- Introduction --}}
        <mj-section background-color="#ffffff" padding="0 30px 40px">
            <mj-column vertical-align="middle" width="54%">
                <mj-text padding-bottom="24px">
                    <strong>Two homes are open for visits this week.</strong> Lorem ipsum dolor sit amet, consectetur
                    adipiscing elit, sed do eiusmod tempor incididunt ut labore.
                </mj-text>
            </mj-column>
            <mj-column vertical-align="middle" width="46%">
                <mj-image
                    alt="Keys on a ring with a small house"
                    src="{{ asset('images/mail/real-estate/keys.png') }}"
                    width="240px"
                />
            </mj-column>
        </mj-section>

        {{-- First home --}}
        <mj-section
            background-color="var(--theme-primary)"
            background-position="left top"
            background-repeat="no-repeat"
            background-size="600px 400px"
            background-url="{{ asset('images/mail/real-estate/pool.png') }}"
            padding="30px"
        >
            <mj-column width="60%">
                <mj-text mj-class="home" padding="256px 20px 36px">Palm Court</mj-text>
            </mj-column>
            <mj-column background-color="#ffffff" width="40%">
                <mj-image
                    alt=""
                    fluid-on-mobile="true"
                    src="{{ asset('images/mail/real-estate/eaves.png') }}"
                />
                <mj-text mj-class="title" padding="24px 16px 8px">Just listed</mj-text>
                <mj-text mj-class="price" padding="0 16px 16px">$525,000</mj-text>
                <mj-text align="center" padding="0 16px">
                    4 bedrooms<br />180 m² and a pool<br />10 minutes to the beach
                </mj-text>
                <mj-button href="https://example.com" padding="24px 16px 32px">Plan a visit</mj-button>
            </mj-column>
        </mj-section>

        {{-- Text next to a picture --}}
        <mj-section background-color="#ffffff" padding="40px 30px">
            <mj-column vertical-align="middle" width="60%">
                <mj-text mj-class="title" padding="0 12px 16px">Ut enim ad minim</mj-text>
                <mj-text align="center" padding="0 12px 24px">
                    Quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure
                    dolor in reprehenderit in voluptate velit esse.
                </mj-text>
                <mj-image
                    alt=""
                    padding="0 0 24px"
                    src="{{ asset('images/mail/real-estate/box.png') }}"
                    width="60px"
                />
            </mj-column>
            <mj-column vertical-align="middle" width="40%">
                <mj-image
                    alt="Cat asleep in an armchair"
                    border-radius="6px"
                    fluid-on-mobile="true"
                    src="{{ asset('images/mail/real-estate/living-room.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Path from the left --}}
        <mj-section background-color="#ffffff" padding="0">
            <mj-column>
                <mj-image
                    align="left"
                    alt=""
                    src="{{ asset('images/mail/real-estate/route.png') }}"
                    width="300px"
                />
            </mj-column>
        </mj-section>

        {{-- Text with a button --}}
        <mj-section background-color="#ffffff" padding="32px 30px">
            <mj-column>
                <mj-text mj-class="title">Selling yours instead?</mj-text>
                <mj-spacer height="18px" />
                <mj-divider />
                <mj-text align="center" padding="18px 24px 24px">
                    Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id
                    est laborum.
                </mj-text>
                <mj-button href="https://example.com">Ask what it is worth</mj-button>
            </mj-column>
        </mj-section>

        {{-- Path from the right --}}
        <mj-section background-color="#ffffff" padding="0">
            <mj-column>
                <mj-image
                    align="right"
                    alt=""
                    src="{{ asset('images/mail/real-estate/lane.png') }}"
                    width="300px"
                />
            </mj-column>
        </mj-section>

        {{-- Picture next to a text --}}
        <mj-section background-color="#ffffff" padding="40px 30px">
            <mj-column vertical-align="middle" width="52%">
                <mj-image
                    alt="Front door between two small trees"
                    border-radius="6px"
                    fluid-on-mobile="true"
                    src="{{ asset('images/mail/real-estate/front-door.png') }}"
                />
            </mj-column>
            <mj-column vertical-align="middle" width="48%">
                <mj-text mj-class="title" padding="24px 12px 16px">Nemo enim ipsam</mj-text>
                <mj-text align="center" padding="0 12px 24px">
                    Voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur.
                </mj-text>
                <mj-image
                    alt=""
                    src="{{ asset('images/mail/real-estate/paint-roller.png') }}"
                    width="60px"
                />
            </mj-column>
        </mj-section>

        {{-- Tips --}}
        <mj-section background-color="#ffffff" padding="8px 30px 24px">
            <mj-column>
                <mj-text mj-class="title">Three tips for your visit</mj-text>
                <mj-spacer height="18px" />
                <mj-divider />
            </mj-column>
        </mj-section>
        <mj-section background-color="#ffffff" padding="0 18px 24px">
            <mj-column>
                <mj-text padding="0 12px 16px">
                    <strong>Come twice.</strong> Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet,
                    adipisci velit, sed quia non numquam.
                </mj-text>
            </mj-column>
            <mj-column>
                <mj-text padding="0 12px 16px">
                    <strong>Meet the neighbors.</strong> At vero eos et accusamus et iusto odio dignissimos ducimus qui
                    blanditiis.
                </mj-text>
            </mj-column>
            <mj-column>
                <mj-text padding="0 12px 16px">
                    <strong>Bring a tape measure.</strong> Nam libero tempore, cum soluta nobis est eligendi optio
                    cumque nihil impedit quo minus.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Second home --}}
        <mj-section
            background-color="#1f4a3a"
            background-position="right top"
            background-repeat="no-repeat"
            background-size="600px 400px"
            background-url="{{ asset('images/mail/real-estate/tree-house.png') }}"
            direction="rtl"
            padding="30px"
        >
            <mj-column width="60%">
                <mj-text mj-class="home" padding="256px 20px 36px">Treetop Cabin</mj-text>
            </mj-column>
            <mj-column background-color="#ffffff" width="40%">
                <mj-image
                    alt=""
                    fluid-on-mobile="true"
                    src="{{ asset('images/mail/real-estate/eaves.png') }}"
                />
                <mj-text mj-class="title" padding="24px 16px 8px">Lower price</mj-text>
                <mj-text mj-class="price" padding="0 16px 16px">$86,000</mj-text>
                <mj-text align="center" padding="0 16px">
                    1 bedroom<br />35 m² and a terrace<br />Swing included
                </mj-text>
                <mj-button href="https://example.com" padding="24px 16px 32px">Plan a visit</mj-button>
            </mj-column>
        </mj-section>

        {{-- Logo --}}
        <mj-section background-color="#ffffff" padding="36px 30px">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/real-estate/logo.png') }}" width="140px" />
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="24px 30px">
            <mj-column>
                <mj-text align="center" css-class="footer" font-size="13px">
                    Found a home already? <a href="https://example.com">Unsubscribe</a><br />
                    Acme, 123 Example Street, Example City
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
