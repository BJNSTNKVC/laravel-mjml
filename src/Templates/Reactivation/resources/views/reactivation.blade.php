{{-- A reminder of what readers miss, with three offers. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="Helvetica, Arial, sans-serif" />
            <mj-text align="center" color="#525252" font-size="14px" line-height="1.5" />
            <mj-class name="heading" color="#1e3a5f" font-size="24px" font-weight="bold" />
            <mj-class name="offer" color="#c2410c" font-size="20px" font-weight="bold" padding-bottom="0" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Header --}}
        <mj-section background-color="#1e3a5f">
            <mj-column vertical-align="middle" width="100px">
                <mj-image
                    align="left"
                    alt="Acme"
                    src="{{ asset('images/mail/reactivation/logo.png') }}"
                    width="50px"
                />
            </mj-column>
            <mj-column vertical-align="middle" width="500px">
                <mj-text align="left" color="#ffffff" font-size="20px">Lorem ipsum dolor sit amet</mj-text>
            </mj-column>
        </mj-section>

        {{-- Message --}}
        <mj-section background-color="#ffffff" padding-bottom="0">
            <mj-column>
                <mj-image alt="Suitcase" src="{{ asset('images/mail/reactivation/suitcase.png') }}" width="190px" />
                <mj-text mj-class="heading">Lorem ipsum dolor,</mj-text>
                <mj-text mj-class="heading">Ut enim ad minim veniam, quis nostrud exercitation ullamco.</mj-text>
                <mj-text color="#c2410c" font-size="18px" font-weight="bold">
                    Duis aute irure dolor in reprehenderit in voluptate velit!
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Offers --}}
        <mj-section background-color="#ffffff">
            <mj-column>
                <mj-image alt="Island" src="{{ asset('images/mail/reactivation/island.png') }}" width="150px" />
                <mj-text mj-class="offer">Lorem ipsum</mj-text>
                <mj-text>$99</mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="Forest" src="{{ asset('images/mail/reactivation/forest.png') }}" width="150px" />
                <mj-text mj-class="offer">Dolor sit</mj-text>
                <mj-text>$99</mj-text>
            </mj-column>
            <mj-column>
                <mj-image alt="Desert" src="{{ asset('images/mail/reactivation/desert.png') }}" width="150px" />
                <mj-text mj-class="offer">Amet elit</mj-text>
                <mj-text>$99</mj-text>
            </mj-column>
        </mj-section>

        {{-- Closing --}}
        <mj-section background-color="#fbd38d">
            <mj-column>
                <mj-text color="#1e3a5f" font-size="20px">Lorem ipsum,</mj-text>
                <mj-text color="#1e3a5f" font-size="20px">The Acme team</mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
