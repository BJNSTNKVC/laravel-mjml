{{-- A header, a banner, text and a row of icons. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-button background-color="var(--theme-accent)" color="#ffffff" font-size="14px" font-weight="bold" />
            <mj-class name="heading" color="var(--theme-primary)" font-size="20px" font-weight="bold" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#ffffff">
        {{-- Header --}}
        <mj-section background-color="#f0f0f0">
            <mj-column>
                <mj-text mj-class="heading">Acme</mj-text>
            </mj-column>
        </mj-section>

        {{-- Banner --}}
        <mj-section
            background-color="var(--theme-primary)"
            background-repeat="no-repeat"
            background-size="cover"
            background-url="{{ asset('images/mail/basic/banner.png') }}"
            padding="60px 0"
        >
            <mj-column>
                <mj-text align="center" color="#ffffff" font-size="40px" line-height="1.2">Lorem ipsum dolor</mj-text>
                <mj-button href="https://example.com">Sit amet</mj-button>
            </mj-column>
        </mj-section>

        {{-- Introduction --}}
        <mj-section background-color="#fafafa">
            <mj-column width="400px">
                <mj-text mj-class="heading">Consectetur adipiscing elit</mj-text>
                <mj-text>
                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore
                    et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut
                    aliquip ex ea commodo consequat.
                </mj-text>
                <mj-button href="https://example.com">Learn more</mj-button>
            </mj-column>
        </mj-section>

        {{-- Image next to text --}}
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-image alt="Mountains" src="{{ asset('images/mail/basic/photo.png') }}" width="200px" />
            </mj-column>
            <mj-column>
                <mj-text mj-class="heading">Sed ut perspiciatis</mj-text>
                <mj-text>
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                    pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Icons --}}
        <mj-section background-color="#fafafa">
            <mj-column>
                <mj-image alt="Calendar" src="{{ asset('images/mail/basic/calendar.png') }}" width="100px" />
            </mj-column>
            <mj-column>
                <mj-image alt="Clock" src="{{ asset('images/mail/basic/clock.png') }}" width="100px" />
            </mj-column>
            <mj-column>
                <mj-image alt="Map pin" src="{{ asset('images/mail/basic/map-pin.png') }}" width="100px" />
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
