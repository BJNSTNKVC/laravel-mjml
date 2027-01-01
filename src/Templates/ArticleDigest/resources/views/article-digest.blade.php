{{-- One lead article, and three smaller ones below it. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Things made by hand</mj-title>
        <mj-preview>Eight turns for one pot, and three crafts to try at home.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="#4d4663" font-size="16px" line-height="1.5" padding="0" />
            <mj-image padding="0" />
            <mj-button
                background-color="#43307a"
                border-radius="8px"
                color="#ffffff"
                font-size="15px"
                font-weight="bold"
                inner-padding="12px 22px"
                padding="0"
            />
            <mj-class
                name="title"
                align="center"
                color="#43307a"
                font-size="18px"
                font-weight="bold"
                line-height="1.3"
                padding="20px 0 0"
            />
            <mj-class
                name="outline"
                background-color="#ffffff"
                border="2px solid #43307a"
                color="#43307a"
                font-size="14px"
                inner-padding="8px 14px"
                padding="0 0 40px"
            />
            <mj-class name="small" align="center" font-size="13px" line-height="1.7" />
        </mj-attributes>
        <mj-style inline="inline">
            .link a { color: #43307a; text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#efebf8">
        {{-- Header --}}
        <mj-section background-color="#43307a" padding="28px 25px">
            <mj-column>
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    src="{{ asset('images/mail/article-digest/logo.png') }}"
                    width="128px"
                />
                <mj-text align="center" color="#d9d0f0" font-size="14px" padding="12px 0 0">
                    Things made by hand, every other month
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Lead article --}}
        <mj-section background-color="#fdf3e1" padding="40px 0">
            <mj-column padding="0 25px" vertical-align="middle">
                <mj-image
                    alt="Clay pot on a potter's wheel, below a shelf with vases"
                    href="https://example.com"
                    src="{{ asset('images/mail/article-digest/pottery.png') }}"
                    width="250px"
                />
            </mj-column>
            <mj-column padding="0 25px" vertical-align="middle">
                <mj-text color="#a84c2a" font-size="14px" font-weight="bold" padding="24px 0 8px">Cover story</mj-text>
                <mj-text color="#43307a" font-size="28px" font-weight="bold" line-height="1.2">
                    Eight turns for one&nbsp;pot
                </mj-text>
                <mj-text padding="14px 0 24px">
                    One wheel, a bucket of water and a lot of wet clay. We spent a weekend finding out why the first pot
                    always wobbles.
                </mj-text>
                <mj-button align="left" href="https://example.com">Meet the potter</mj-button>
            </mj-column>
        </mj-section>

        {{-- More articles --}}
        <mj-section background-color="#ffffff" padding="40px 0 0">
            <mj-column padding="0 16px">
                <mj-image
                    alt="Ball of wool with two knitting needles"
                    href="https://example.com"
                    src="{{ asset('images/mail/article-digest/knitting.png') }}"
                    width="168px"
                />
                <mj-text mj-class="title">Hats for cold ears</mj-text>
                <mj-text align="center" font-size="15px" padding="8px 0 18px">
                    Knit one in an evening, with one ball of wool.
                </mj-text>
                <mj-button href="https://example.com" mj-class="outline">Find your wool</mj-button>
            </mj-column>
            <mj-column padding="0 16px">
                <mj-image
                    alt="Embroidery hoop with three flowers"
                    href="https://example.com"
                    src="{{ asset('images/mail/article-digest/embroidery.png') }}"
                    width="168px"
                />
                <mj-text mj-class="title">Flowers in thread</mj-text>
                <mj-text align="center" font-size="15px" padding="8px 0 18px">
                    Two simple stitches fill a whole meadow.
                </mj-text>
                <mj-button href="https://example.com" mj-class="outline">Try a stitch</mj-button>
            </mj-column>
            <mj-column padding="0 16px">
                <mj-image
                    alt="Wooden spoon and a carving knife"
                    href="https://example.com"
                    src="{{ asset('images/mail/article-digest/carving.png') }}"
                    width="168px"
                />
                <mj-text mj-class="title">Carve a spoon</mj-text>
                <mj-text align="center" font-size="15px" padding="8px 0 18px">
                    Bring a sharp knife, not your phone.
                </mj-text>
                <mj-button href="https://example.com" mj-class="outline">Pick a branch</mj-button>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="24px 25px">
            <mj-column>
                <mj-text css-class="link" mj-class="small">
                    You get this email because you read our magazine.<br />
                    Acme, 123 Example Street, Example City<br />
                    <a href="https://example.com">Read it online</a> or <a href="https://example.com">unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
