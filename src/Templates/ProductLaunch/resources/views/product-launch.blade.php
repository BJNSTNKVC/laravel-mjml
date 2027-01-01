{{-- A new product, with a picture of each color and design. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Our new umbrella is here</mj-title>
        <mj-preview>It fits in your pocket and comes in five colors.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-primary)" font-size="16px" line-height="1.5" />
            <mj-image padding="0" />
            <mj-button
                background-color="#ffffff"
                border-radius="24px"
                font-size="16px"
                font-weight="bold"
                inner-padding="12px 28px"
            />
            <mj-class
                name="title"
                align="center"
                color="#ffffff"
                font-size="22px"
                font-weight="bold"
                line-height="1.3"
                padding-bottom="0"
            />
            <mj-class name="light" align="center" color="#ffffff" />
        </mj-attributes>
        <mj-style inline="inline">
            .link a { color: var(--theme-primary); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Logo --}}
        <mj-section background-color="var(--theme-primary)" padding="20px 0">
            <mj-column>
                <mj-image
                    alt="Acme"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/logo.png') }}"
                    width="128px"
                />
            </mj-column>
        </mj-section>

        {{-- Product and its colors --}}
        <mj-section background-color="#ffffff" padding="40px 0 0">
            <mj-column>
                <mj-text align="center" color="#9d174d" font-weight="bold" padding-bottom="0">New this autumn</mj-text>
                <mj-text align="center" font-size="36px" font-weight="bold" line-height="1.2" padding-bottom="4px">
                    Pocket Umbrella
                </mj-text>
                <mj-text align="center" font-size="18px" padding-bottom="24px">
                    Five bright colors for grey days
                </mj-text>
                <mj-image
                    alt="Five open umbrellas in blue, yellow, orange, green and red"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/colors.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- What makes it special --}}
        <mj-section background-color="#ffffff" padding="32px 0">
            <mj-column vertical-align="middle">
                <mj-text font-size="18px">
                    It weighs <strong style="color: #0f766e;">less than an apple</strong>, so keep it in your bag all
                    year. When it rains, <strong style="color: #9d174d;">one click</strong> opens it.
                </mj-text>
                <mj-button
                    align="left"
                    background-color="var(--theme-primary)"
                    color="#ffffff"
                    href="https://example.com"
                >
                    See how it folds
                </mj-button>
            </mj-column>
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Folded umbrella in a bag, next to an apple"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/bag.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Order --}}
        <mj-section background-color="#0f766e" padding="0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Open umbrella that leans into the wind"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/wind.png') }}"
                />
            </mj-column>
            <mj-column padding="32px 0" vertical-align="middle">
                <mj-text mj-class="title">Calm in a storm</mj-text>
                <mj-text mj-class="light">
                    Its eight ribs bend with the wind instead of breaking, then spring back into shape.
                </mj-text>
                <mj-button color="#0f766e" href="https://example.com">Pre-order now</mj-button>
            </mj-column>
        </mj-section>

        {{-- Designs --}}
        <mj-section background-color="#9d174d" direction="rtl" padding="0">
            <mj-column vertical-align="middle">
                <mj-image
                    alt="Four umbrellas from above, each in another design"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/designs.png') }}"
                />
            </mj-column>
            <mj-column padding="32px 0" vertical-align="middle">
                <mj-text mj-class="title">Dots or stripes?</mj-text>
                <mj-text mj-class="light">
                    Choose from four designs. Each comes with a sleeve made of the same fabric.
                </mj-text>
                <mj-button color="#9d174d" href="https://example.com">Compare designs</mj-button>
            </mj-column>
        </mj-section>

        {{-- Large picture --}}
        <mj-section padding="0">
            <mj-column>
                <mj-image
                    alt="Four people with umbrellas on a walk in the rain"
                    href="https://example.com"
                    src="{{ asset('images/mail/product-launch/walk.png') }}"
                />
            </mj-column>
        </mj-section>

        {{-- Link to the website --}}
        <mj-section background-color="#fbd38d" padding="12px 0">
            <mj-column>
                <mj-text align="center" css-class="link" font-size="18px" font-weight="bold">
                    <a href="https://example.com">example.com</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Footer --}}
        <mj-section padding="16px 0">
            <mj-column>
                <mj-text align="center" css-class="link" font-size="12px">
                    You get this email because you asked for news.<br />
                    Acme, 123 Example Street, Example City<br />
                    <a href="https://example.com">Unsubscribe</a>
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
