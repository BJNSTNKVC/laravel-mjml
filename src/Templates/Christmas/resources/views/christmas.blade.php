{{-- Holiday stories or recipes, with pictures on both sides. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Merry Christmas</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="Georgia, serif" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-navbar-link color="var(--theme-primary)" font-size="14px" padding="10px 15px" />
            <mj-button
                background-color="var(--theme-accent)"
                color="#ffffff"
                font-size="16px"
                inner-padding="12px 25px"
            />
            <mj-class name="picture" padding="0 30px 20px" />
            <mj-class
                name="heading"
                color="var(--theme-primary)"
                font-size="20px"
                font-weight="bold"
                padding="0 30px 10px"
            />
            <mj-class name="story" padding="0 30px 10px" />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: var(--theme-accent); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Header --}}
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/christmas/logo.png') }}" width="50px" />
                <mj-navbar>
                    <mj-navbar-link href="https://example.com">Lorem</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Ipsum</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Dolor</mj-navbar-link>
                </mj-navbar>
            </mj-column>
        </mj-section>

        {{-- Large image --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image
                    alt="Christmas tree"
                    padding="0"
                    src="{{ asset('images/mail/christmas/village.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Title --}}
        <mj-section background-color="#ffffff" padding="30px 0 10px">
            <mj-column>
                <mj-text align="center" color="var(--theme-primary)" font-size="30px" line-height="1.2">
                    Merry Christmas
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- First story --}}
        <mj-section background-color="#ffffff" padding-bottom="0">
            <mj-column>
                <mj-image
                    alt="Gingerbread man"
                    mj-class="picture"
                    src="{{ asset('images/mail/christmas/gingerbread.png') }}"
                />
            </mj-column>
            <mj-column>
                <mj-text mj-class="heading">Lorem ipsum dolor</mj-text>
                <mj-text mj-class="story">
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                    pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt.
                </mj-text>
                <mj-text mj-class="story">
                    <a class="link" href="https://example.com">Read more</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Second story --}}
        <mj-section background-color="#ffffff" direction="rtl" padding-bottom="0">
            <mj-column>
                <mj-image
                    alt="Ornament"
                    mj-class="picture"
                    src="{{ asset('images/mail/christmas/ornament.png') }}"
                />
            </mj-column>
            <mj-column>
                <mj-text mj-class="heading">Consectetur adipiscing</mj-text>
                <mj-text mj-class="story">
                    Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur
                    magni dolores eos qui ratione voluptatem sequi nesciunt.
                </mj-text>
                <mj-text mj-class="story">
                    <a class="link" href="https://example.com">Read more</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Third story --}}
        <mj-section background-color="#ffffff" padding-bottom="0">
            <mj-column>
                <mj-image
                    alt="Snowman"
                    mj-class="picture"
                    src="{{ asset('images/mail/christmas/snowman.png') }}"
                />
            </mj-column>
            <mj-column>
                <mj-text mj-class="heading">Excepteur sint</mj-text>
                <mj-text mj-class="story">
                    Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo
                    consequat. Quis autem vel eum iure reprehenderit qui in ea voluptate.
                </mj-text>
                <mj-text mj-class="story">
                    <a class="link" href="https://example.com">Read more</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Button --}}
        <mj-section background-color="#ffffff" padding="10px 0 30px">
            <mj-column>
                <mj-button href="https://example.com">Visit our blog</mj-button>
            </mj-column>
        </mj-section>

        {{-- Closing image --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image alt="Stockings" padding="0" src="{{ asset('images/mail/christmas/stockings.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/christmas/logo.png') }}" width="50px" />
                <mj-social>
                    <mj-social-element alt="Facebook" href="https://example.com" name="facebook-noshare" />
                    <mj-social-element alt="Pinterest" href="https://example.com" name="pinterest-noshare" />
                    <mj-social-element alt="Instagram" href="https://example.com" name="instagram" />
                </mj-social>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
