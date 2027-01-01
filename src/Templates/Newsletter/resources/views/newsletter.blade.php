{{-- Stories with a picture each, and a large image in between. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="1.5" />
            <mj-divider border-color="#e5e7eb" border-width="1px" padding="20px 0 0" />
            <mj-class name="heading" color="var(--theme-primary)" font-size="20px" font-weight="bold" />
        </mj-attributes>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Header --}}
        <mj-section background-color="#ffffff" padding-bottom="0">
            <mj-column>
                <mj-image alt="Acme" src="{{ asset('images/mail/newsletter/logo.png') }}" width="50px" />
                <mj-divider />
            </mj-column>
        </mj-section>

        {{-- Introduction --}}
        <mj-section background-color="#fafafa" padding-bottom="0">
            <mj-column>
                <mj-text align="center" color="var(--theme-primary)" font-size="20px">
                    Lorem ipsum dolor sit amet
                </mj-text>
                <mj-divider />
            </mj-column>
        </mj-section>

        {{-- First story --}}
        <mj-section background-color="#ffffff">
            <mj-column width="21.6667%">
                <mj-image
                    alt="Lighthouse"
                    padding="10px 15px"
                    src="{{ asset('images/mail/newsletter/lighthouse.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="58.3333%">
                <mj-text mj-class="heading">Consectetur adipiscing</mj-text>
                <mj-text>
                    Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
                    pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Large image --}}
        <mj-section background-color="#f0f0f0">
            <mj-column>
                <mj-text align="center" mj-class="heading">Ut enim ad minim veniam</mj-text>
                <mj-image alt="Coast" src="{{ asset('images/mail/newsletter/coast.png') }}" />
            </mj-column>
        </mj-section>

        {{-- Second story --}}
        <mj-section background-color="#fafafa">
            <mj-column width="21.6667%">
                <mj-image
                    alt="Sailboat"
                    padding="10px 15px"
                    src="{{ asset('images/mail/newsletter/sailboat.png') }}"
                    width="100px"
                />
            </mj-column>
            <mj-column width="58.3333%">
                <mj-text mj-class="heading">Sed ut perspiciatis</mj-text>
                <mj-text>
                    Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur
                    magni dolores eos qui ratione voluptatem sequi nesciunt.
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Social networks --}}
        <mj-section background-color="#f0f0f0">
            <mj-column>
                <mj-text align="center">Follow Acme</mj-text>
                <mj-social>
                    <mj-social-element alt="Facebook" href="https://example.com" name="facebook-noshare" />
                    <mj-social-element alt="X" href="https://example.com" name="x-noshare" />
                </mj-social>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
