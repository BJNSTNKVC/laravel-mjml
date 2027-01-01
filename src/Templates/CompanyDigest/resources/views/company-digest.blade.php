{{-- Many articles, each with a picture and a short summary. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-section padding="0" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-divider border-color="#dbe3ee" border-width="1px" padding="20px 25px" />
            <mj-class
                name="heading"
                color="var(--theme-primary)"
                font-size="18px"
                font-weight="bold"
                line-height="1.3"
            />
            <mj-class name="small" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            a { color: var(--theme-primary); text-decoration: underline; }
            .title a { text-decoration: none; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Header --}}
        <mj-section padding="10px 0">
            <mj-group>
                <mj-column width="60%">
                    <mj-text mj-class="small">What we read at Acme</mj-text>
                </mj-column>
                <mj-column width="40%">
                    <mj-text align="right" mj-class="small"><a href="https://example.com">Open online</a></mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Large image --}}
        <mj-section>
            <mj-column>
                <mj-image
                    alt="Newsstand"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/company-digest/newsstand.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Edition --}}
        <mj-section padding-top="20px">
            <mj-column width="50%">
                <mj-text align="center">Lorem ipsum dolor sit amet</mj-text>
                <mj-text align="center" mj-class="heading">Spring edition 2030</mj-text>
                <mj-divider border-color="var(--theme-accent)" border-width="2px" padding="5px 25px" />
                <mj-divider border-color="var(--theme-accent)" border-width="2px" padding="5px 25px" width="45%" />
            </mj-column>
        </mj-section>

        {{-- Introduction --}}
        <mj-section padding-top="20px">
            <mj-column>
                <mj-text>Dear John,</mj-text>
                <mj-text>
                    Consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut
                    enim ad minim veniam.
                </mj-text>
                <mj-text>Ullamco laboris nisi ut aliquip ex ea.</mj-text>
            </mj-column>
        </mj-section>

        {{-- Editor --}}
        <mj-section>
            <mj-column>
                <mj-table color="var(--theme-text)" font-size="14px" line-height="1.5">
                    <tr>
                        <td style="width: 75px;">
                            <img
                                alt="Portrait of Jane Doe"
                                height="60"
                                src="{{ asset('images/mail/company-digest/portrait.png') }}"
                                style="display: block;"
                                width="60"
                            />
                        </td>
                        <td>
                            <strong>Jane Doe</strong><br />
                            Editor of the <a href="https://example.com">Acme blog</a>
                        </td>
                    </tr>
                </mj-table>
                <mj-divider />
            </mj-column>
        </mj-section>

        {{-- First article --}}
        <mj-section direction="rtl">
            <mj-column width="25%">
                <mj-image
                    align="left"
                    alt="Telescope"
                    href="https://example.com"
                    src="{{ asset('images/mail/company-digest/telescope.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="75%">
                <mj-text css-class="title" mj-class="heading" padding-bottom="0">
                    <a href="https://example.com">Quis nostrud exercitation ullamco</a>
                </mj-text>
                <mj-text>
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Second article --}}
        <mj-section direction="rtl">
            <mj-column width="25%">
                <mj-image
                    align="left"
                    alt="Beehive"
                    href="https://example.com"
                    src="{{ asset('images/mail/company-digest/beehive.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="75%">
                <mj-text css-class="title" mj-class="heading" padding-bottom="0">
                    <a href="https://example.com">Excepteur sint occaecat cupidatat</a>
                </mj-text>
                <mj-text>
                    Non proident sunt in culpa qui officia deserunt mollit anim id est laborum sed ut perspiciatis.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Third article --}}
        <mj-section direction="rtl">
            <mj-column width="25%">
                <mj-image
                    align="left"
                    alt="Paper plane"
                    href="https://example.com"
                    src="{{ asset('images/mail/company-digest/paper-plane.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="75%">
                <mj-text css-class="title" mj-class="heading" padding-bottom="0">
                    <a href="https://example.com">Nemo enim ipsam voluptatem</a>
                </mj-text>
                <mj-text>
                    Quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Fourth article --}}
        <mj-section direction="rtl">
            <mj-column width="25%">
                <mj-image
                    align="left"
                    alt="Hourglass"
                    href="https://example.com"
                    src="{{ asset('images/mail/company-digest/hourglass.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="75%">
                <mj-text css-class="title" mj-class="heading" padding-bottom="0">
                    <a href="https://example.com">Neque porro quisquam est</a>
                </mj-text>
                <mj-text>
                    Adipisci velit, sed quia non numquam eius modi tempora incidunt ut labore.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Divider --}}
        <mj-section>
            <mj-column>
                <mj-divider />
            </mj-column>
        </mj-section>

        {{-- First large article --}}
        <mj-section padding-bottom="20px">
            <mj-column>
                <mj-text css-class="title" mj-class="heading">
                    <a href="https://example.com">At vero eos et accusamus</a>
                </mj-text>
                <mj-image
                    alt="Wind turbines"
                    href="https://example.com"
                    padding="0 25px"
                    src="{{ asset('images/mail/company-digest/wind-turbines.png') }}"
                />
                <mj-text>
                    Et iusto odio dignissimos ducimus qui blanditiis praesentium voluptatum deleniti atque corrupti quos
                    dolores et quas molestias.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Second large article --}}
        <mj-section padding-bottom="20px">
            <mj-column>
                <mj-text css-class="title" mj-class="heading">
                    <a href="https://example.com">Temporibus autem quibusdam</a>
                </mj-text>
                <mj-image
                    alt="Planets"
                    href="https://example.com"
                    padding="0 25px"
                    src="{{ asset('images/mail/company-digest/planets.png') }}"
                />
                <mj-text>
                    Itaque earum rerum hic tenetur a sapiente delectus, ut aut reiciendis voluptatibus maiores alias
                    consequatur.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Third large article --}}
        <mj-section padding-bottom="20px">
            <mj-column>
                <mj-text css-class="title" mj-class="heading">
                    <a href="https://example.com">Nam libero tempore</a>
                </mj-text>
                <mj-image
                    alt="Fish at a reef"
                    href="https://example.com"
                    padding="0 25px"
                    src="{{ asset('images/mail/company-digest/reef.png') }}"
                />
                <mj-text>
                    Cum soluta nobis est eligendi optio cumque nihil impedit quo minus id quod maxime placeat facere
                    possimus, omnis voluptas assumenda est.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Logo and social networks --}}
        <mj-section>
            <mj-column>
                <mj-divider padding-top="0" />
            </mj-column>
        </mj-section>
        <mj-section>
            <mj-group>
                <mj-column vertical-align="middle" width="50%">
                    <mj-image
                        align="left"
                        alt="Acme"
                        href="https://example.com"
                        padding="10px 0 10px 25px"
                        src="{{ asset('images/mail/company-digest/logo.png') }}"
                        width="105px"
                    />
                </mj-column>
                <mj-column vertical-align="middle" width="50%">
                    <mj-social align="right" icon-size="24px" padding="10px 21px 10px 0">
                        <mj-social-element alt="LinkedIn" href="https://example.com" name="linkedin-noshare" />
                        <mj-social-element alt="Instagram" href="https://example.com" name="instagram" />
                        <mj-social-element alt="Vimeo" href="https://example.com" name="vimeo" />
                        <mj-social-element alt="X" href="https://example.com" name="x-noshare" />
                    </mj-social>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding-bottom="20px">
            <mj-column>
                <mj-text mj-class="small">
                    Acme, 123 Example Street, Example City<br />
                    Had enough to read? <a href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
