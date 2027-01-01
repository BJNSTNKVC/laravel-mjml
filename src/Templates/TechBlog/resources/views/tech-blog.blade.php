{{-- Reviews with pictures and links, above a few short reads. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Tried and tested by the Acme team</mj-title>
        <mj-preview>A 3D printer, a drone and a robot, and a few quick reads.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="16px" line-height="1.6" padding="0" />
            <mj-button
                align="left"
                background-color="var(--theme-primary)"
                border-radius="50px"
                color="#ffffff"
                font-size="16px"
                inner-padding="12px 22px"
                padding="0"
            />
            <mj-divider border-color="#c3cfdf" border-width="2px" padding="0" />
            <mj-class
                name="label"
                align="right"
                color="var(--theme-primary)"
                container-background-color="#fbd38d"
                font-size="14px"
                line-height="1.3"
                padding="4px 10px"
            />
            <mj-class
                name="title"
                color="var(--theme-primary)"
                font-size="22px"
                font-weight="bold"
                line-height="1.35"
                padding="26px 0 12px"
            />
            <mj-class name="story" font-size="19px" font-weight="bold" line-height="1.4" padding="26px 0 12px" />
            <mj-class name="footer" align="center" color="#ffffff" font-size="14px" />
        </mj-attributes>
        <mj-style inline="inline">
            .label { border-radius: 0 0 0 10px; }
            .story a { color: var(--theme-primary); text-decoration: none; }
            .footer a { color: #fbd38d; text-decoration: underline; }
            .mj-full-width-mobile { width: 100% !important; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Space above the email --}}
        <mj-section padding="0">
            <mj-column>
                <mj-spacer height="20px" />
            </mj-column>
        </mj-section>

        {{-- Header --}}
        <mj-section
            background-color="var(--theme-primary)"
            background-position="bottom center"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/tech-blog/circuit.png') }}"
            border-radius="20px 20px 0 0"
            padding="50px 30px 90px"
        >
            <mj-column>
                <mj-image
                    align="left"
                    alt="Acme"
                    padding="0"
                    src="{{ asset('images/mail/tech-blog/logo.png') }}"
                    width="128px"
                />
                <mj-spacer height="36px" />
                <mj-text color="#ffffff" font-size="32px" font-weight="bold" line-height="1.3">
                    Tried and tested<br />by the Acme team
                </mj-text>
                <mj-spacer height="16px" />
                <mj-text color="#dbe3ee">Reviews from May 2030</mj-text>
            </mj-column>
        </mj-section>

        {{-- Main article --}}
        <mj-section
            background-color="#f3f6fa"
            border-left="2px solid #dbe3ee"
            border-right="2px solid #dbe3ee"
            padding="40px 30px 0"
        >
            <mj-column>
                <mj-image
                    alt="3D printer"
                    border-radius="0 10px 0 0"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/tech-blog/printer.png') }}"
                />
                <mj-text css-class="label" mj-class="label">3D printing</mj-text>
                <mj-text mj-class="title">Lorem ipsum dolor sit amet</mj-text>
                <mj-text padding-bottom="28px">
                    Consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut
                    enim ad minim.
                </mj-text>
                <mj-button href="https://example.com">
                    Open the article <span style="color: #fbd38d; margin-left: 4px;">→</span>
                </mj-button>
            </mj-column>
        </mj-section>

        {{-- Two articles --}}
        <mj-section
            background-color="#f3f6fa"
            border-left="2px solid #dbe3ee"
            border-right="2px solid #dbe3ee"
            padding="40px 30px 0"
        >
            <mj-column padding="0 0 40px" width="48%">
                <mj-image
                    alt="Drone above fields"
                    border-radius="0 10px 0 0"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/tech-blog/drone.png') }}"
                />
                <mj-text css-class="label" mj-class="label">Drones</mj-text>
                <mj-text mj-class="title">Duis aute irure</mj-text>
                <mj-text padding-bottom="28px">
                    In reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur sint occaecat non.
                </mj-text>
                <mj-button href="https://example.com">
                    Open the article <span style="color: #fbd38d; margin-left: 4px;">→</span>
                </mj-button>
            </mj-column>
            <mj-column width="4%"></mj-column>
            <mj-column padding="0 0 40px" width="48%">
                <mj-image
                    alt="Waving robot"
                    border-radius="0 10px 0 0"
                    fluid-on-mobile="true"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/tech-blog/robot.png') }}"
                />
                <mj-text css-class="label" mj-class="label">Robots</mj-text>
                <mj-text mj-class="title">Sed ut perspiciatis</mj-text>
                <mj-text padding-bottom="28px">
                    Unde omnis iste natus error sit voluptatem accusantium doloremque laudantium totam.
                </mj-text>
                <mj-button href="https://example.com">
                    Open the article <span style="color: #fbd38d; margin-left: 4px;">→</span>
                </mj-button>
            </mj-column>
        </mj-section>

        {{-- Quick reads --}}
        <mj-section
            background-color="#e6ecf4"
            border-left="2px solid #dbe3ee"
            border-right="2px solid #dbe3ee"
            padding="40px 30px 12px"
        >
            <mj-column>
                <mj-text
                    color="var(--theme-primary)"
                    font-size="26px"
                    font-weight="bold"
                    line-height="1.4"
                    padding-bottom="30px"
                >
                    Quick reads
                </mj-text>
                <mj-divider />
                <mj-text css-class="story" mj-class="story">
                    <a href="https://example.com">Nemo enim ipsam voluptatem</a>
                </mj-text>
                <mj-text padding-bottom="28px">
                    Quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos.
                </mj-text>
                <mj-divider />
                <mj-text css-class="story" mj-class="story">
                    <a href="https://example.com">Neque porro quisquam est</a>
                </mj-text>
                <mj-text padding-bottom="28px">
                    Qui dolorem ipsum quia dolor sit amet, adipisci velit, sed quia non numquam eius modi tempora.
                </mj-text>
                <mj-divider />
                <mj-text css-class="story" mj-class="story">
                    <a href="https://example.com">At vero eos et accusamus</a>
                </mj-text>
                <mj-text padding-bottom="28px">
                    Et iusto odio dignissimos ducimus qui blanditiis praesentium voluptatum deleniti atque corrupti.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section background-color="var(--theme-primary)" padding="40px 30px">
            <mj-column>
                <mj-text css-class="footer" mj-class="footer">
                    Pictures missing? <a href="https://example.com">See the online version</a>
                </mj-text>
                <mj-spacer height="16px" />
                <mj-text css-class="footer" mj-class="footer">
                    No more reviews? <a href="https://example.com">Unsubscribe</a>
                </mj-text>
                <mj-spacer height="16px" />
                <mj-text css-class="footer" mj-class="footer">Acme, 123 Example Street, Example City</mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
