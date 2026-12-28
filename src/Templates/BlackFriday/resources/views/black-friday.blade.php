{{-- One big offer on a dark background, with a discount code. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Black Friday starts today</mj-title>
        <mj-preview>Every gift costs less until Monday. The code is inside.</mj-preview>
        <mj-attributes>
            <mj-all font-family="Helvetica, Arial, sans-serif" />
            <mj-text align="center" color="#ffffff" font-size="18px" line-height="1.5" />
            <mj-navbar-link color="#ffffff" font-size="14px" padding="10px 20px" />
            <mj-button
                background-color="#fbd38d"
                color="#111827"
                font-size="18px"
                font-weight="bold"
                inner-padding="12px 30px"
            />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#f0f0f0">
        {{-- Header --}}
        <mj-section background-color="#111827">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/black-friday/logo.png') }}" width="50px" />
                <mj-navbar>
                    <mj-navbar-link href="https://example.com">Lorem</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Ipsum</mj-navbar-link>
                    <mj-navbar-link href="https://example.com">Dolor</mj-navbar-link>
                </mj-navbar>
            </mj-column>
        </mj-section>

        {{-- Large image --}}
        <mj-section background-color="#111827" padding="0">
            <mj-column>
                <mj-image alt="Gifts" padding="0" src="{{ asset('images/mail/black-friday/gifts.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Offer --}}
        <mj-section background-color="#111827" padding-bottom="0">
            <mj-column>
                <mj-text font-size="44px" font-weight="bold" line-height="1.2">Black Friday<br />starts today</mj-text>
                <mj-text color="#fbd38d" font-size="25px" font-weight="bold" padding-bottom="0">
                    Every gift is 30% less*
                </mj-text>
                <mj-text>Type <b>ACME30</b> in your cart</mj-text>
                <mj-button href="https://example.com">See the deals</mj-button>
            </mj-column>
        </mj-section>

        {{-- Conditions --}}
        <mj-section background-color="#111827">
            <mj-column>
                <mj-text color="#d1d5db" font-size="12px">
                    * Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                    pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa.
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
