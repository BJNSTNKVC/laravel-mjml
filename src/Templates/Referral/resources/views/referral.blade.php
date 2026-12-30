{{-- A large image, an offer with a code to share and a button. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="Helvetica, Arial, sans-serif" />
            <mj-text align="center" color="#525252" font-size="14px" line-height="1.5" />
            <mj-button background-color="#c2410c" color="#ffffff" font-size="16px" font-weight="bold" />
            <mj-class name="heading" color="#1e3a5f" font-size="20px" font-weight="bold" />
            <mj-class name="offer" color="#c2410c" font-weight="bold" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Large image --}}
        <mj-section background-color="#ffffff" padding="0">
            <mj-column>
                <mj-image alt="Friends" padding="0" src="{{ asset('images/mail/referral/friends.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Introduction --}}
        <mj-section background-color="#ffffff" padding-bottom="0">
            <mj-column>
                <mj-text mj-class="heading">Hello John!</mj-text>
                <mj-text font-size="18px">
                    Lorem ipsum dolor sit amet?<br />
                    Consectetur adipiscing elit sed do.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Offer --}}
        <mj-section background-color="#ffffff" padding="10px 0">
            <mj-column>
                <mj-text font-size="25px" mj-class="offer" padding-bottom="0">Save 20% together</mj-text>
                <mj-text font-size="18px" mj-class="offer" padding-top="0">Ut enim ad minim veniam JOHN20!</mj-text>
                <mj-button href="https://example.com">Invite someone</mj-button>
            </mj-column>
        </mj-section>

        {{-- Closing --}}
        <mj-section background-color="#ffffff" padding-top="0">
            <mj-column>
                <mj-text>
                    Kind regards,<br />
                    Acme
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
