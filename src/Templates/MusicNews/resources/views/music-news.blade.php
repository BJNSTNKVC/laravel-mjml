{{-- A longer story in parts, each with a large picture. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-button
                background-color="var(--theme-accent)"
                border-radius="6px"
                color="#ffffff"
                font-size="14px"
                font-weight="bold"
            />
            <mj-divider border-color="#c3cfde" border-width="1px" />
            <mj-class
                name="heading"
                color="var(--theme-primary)"
                font-size="20px"
                font-weight="bold"
                line-height="1.2"
            />
            <mj-class name="small" font-size="12px" />
        </mj-attributes>
        <mj-style inline="inline">
            a { color: var(--theme-primary); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#f0f0f0">
        {{-- Header --}}
        <mj-section>
            <mj-group>
                <mj-column vertical-align="middle" width="60%">
                    <mj-image align="left" alt="Acme" src="{{ asset('images/mail/music-news/logo.png') }}" width="140px" />
                </mj-column>
                <mj-column vertical-align="middle" width="40%">
                    <mj-text align="right" mj-class="small">January 2030</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Introduction --}}
        <mj-section background-color="var(--theme-primary)">
            <mj-column>
                <mj-text color="#ffffff" mj-class="heading">Hello John,</mj-text>
                <mj-text color="#dbe3ee">
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore
                    et dolore magna aliqua.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- First part --}}
        <mj-section>
            <mj-column background-color="#ffffff">
                <mj-image
                    alt="Guitar"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/music-news/guitar.png') }}"
                />
                <mj-text mj-class="heading" padding-bottom="0" padding-top="25px">Ut enim ad minim veniam</mj-text>
                <mj-text padding-bottom="25px">
                    Quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure
                    dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Video --}}
        <mj-section padding-top="0">
            <mj-column background-color="#ffffff">
                <mj-image
                    alt="Drum kit with a play button"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/music-news/drums.png') }}"
                />
                <mj-text mj-class="heading" padding-bottom="0" padding-top="25px">Sed ut perspiciatis</mj-text>
                <mj-text padding-bottom="25px">
                    Nemo enim ipsam voluptatem quia voluptas sit aspernatur.
                    <a href="https://example.com">Watch the video</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Second part --}}
        <mj-section padding-top="0">
            <mj-column background-color="#ffffff">
                <mj-image
                    alt="Piano"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/music-news/piano.png') }}"
                />
                <mj-text mj-class="heading" padding-bottom="0" padding-top="25px">Neque porro quisquam</mj-text>
                <mj-text padding-bottom="25px">
                    At vero eos et accusamus et iusto odio dignissimos ducimus qui blanditiis praesentium voluptatum
                    deleniti atque corrupti. <a href="https://example.com">Read more</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Last part --}}
        <mj-section padding-top="0">
            <mj-column background-color="#ffffff">
                <mj-image
                    alt="Record player"
                    href="https://example.com"
                    padding="0"
                    src="{{ asset('images/mail/music-news/record-player.png') }}"
                />
                <mj-text mj-class="heading" padding-bottom="0" padding-top="25px">Excepteur sint occaecat</mj-text>
                <mj-text>
                    Cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Itaque earum
                    rerum hic tenetur a sapiente delectus.
                </mj-text>
                <mj-button href="https://example.com" padding-bottom="25px">Hear a sample</mj-button>
            </mj-column>
        </mj-section>

        {{-- Closing --}}
        <mj-section background-color="var(--theme-primary)">
            <mj-column>
                <mj-text color="#ffffff">
                    Until the next song,<br />
                    Acme
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Social networks --}}
        <mj-section padding-bottom="0">
            <mj-column>
                <mj-social icon-size="28px" inner-padding="4px 12px">
                    <mj-social-element alt="Instagram" href="https://example.com" name="instagram" />
                    <mj-social-element alt="SoundCloud" href="https://example.com" name="soundcloud" />
                    <mj-social-element alt="YouTube" href="https://example.com" name="youtube" />
                    <mj-social-element alt="Facebook" href="https://example.com" name="facebook-noshare" />
                </mj-social>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding-top="0">
            <mj-column>
                <mj-text align="center" mj-class="small">
                    Pictures missing? <a href="https://example.com">Open the email online</a>
                </mj-text>
                <mj-divider />
                <mj-text mj-class="small">
                    You signed up for this email on our website.
                    <a href="https://example.com">Unsubscribe</a> or see
                    <a href="https://example.com">how we use your data</a>.
                </mj-text>
                <mj-text mj-class="small">
                    Acme, 123 Example Street, Example City<br />
                    <a href="mailto:hello@example.com">hello@example.com</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
