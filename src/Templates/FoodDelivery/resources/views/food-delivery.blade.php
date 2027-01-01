{{-- A delivered order, with its products, total and address. --}}
<mjml lang="en">
    <mj-head>
        <mj-title>Lorem ipsum dolor sit amet</mj-title>
        <mj-preview>Consectetur adipiscing elit, sed do eiusmod tempor.</mj-preview>
        <mj-attributes>
            <mj-all font-family="var(--theme-font)" />
            <mj-text color="var(--theme-text)" font-size="14px" line-height="20px" padding="0" />
            <mj-image align="left" padding="0" />
            <mj-class name="row" background-color="#ffffff" padding="0 30px 20px" />
            <mj-class name="total" background-color="#f0f0f0" padding="0 30px 20px" />
            <mj-class
                name="heading"
                color="var(--theme-primary)"
                font-size="16px"
                font-weight="bold"
                line-height="30px"
            />
            <mj-class name="label" color="var(--theme-primary)" font-weight="bold" />
            <mj-class name="small" font-size="12px" line-height="18px" />
            <mj-class
                name="number"
                align="right"
                background-color="#f0f0f0"
                border-radius="15px"
                color="var(--theme-primary)"
                font-size="12px"
                inner-padding="8px 15px"
                padding="0"
            />
        </mj-attributes>
        <mj-style inline="inline">
            .link { color: var(--theme-primary); text-decoration: underline; }
        </mj-style>
    </mj-head>
    <mj-body background-color="#dbe3ee">
        {{-- Link to the browser --}}
        <mj-section>
            <mj-column>
                <mj-text align="center" mj-class="small">
                    Can't see this email well?
                    <a class="link" href="https://example.com">Open it in the browser</a>
                </mj-text>
            </mj-column>
        </mj-section>

        {{-- Greeting --}}
        <mj-section background-color="var(--theme-primary)" border-radius="8px" padding="0">
            <mj-column padding="30px" width="55%">
                <mj-image alt="Acme" src="{{ asset('images/mail/food-delivery/logo.png') }}" width="50px" />
                <mj-text color="#ffffff" font-size="20px" font-weight="bold" line-height="30px" padding="25px 0 15px">
                    Lorem ipsum,<br />
                    dolor sit amet!
                </mj-text>
                <mj-text color="#dbe3ee">Consectetur adipiscing elit, sed do eiusmod tempor.</mj-text>
            </mj-column>
            <mj-column vertical-align="bottom" width="45%">
                <mj-image
                    align="center"
                    alt="Bowl of noodles"
                    src="{{ asset('images/mail/food-delivery/bowl.png') }}"
                    width="270px"
                />
            </mj-column>
        </mj-section>

        <mj-section padding="0">
            <mj-column>
                <mj-spacer height="15px" />
            </mj-column>
        </mj-section>

        {{-- Products --}}
        <mj-section border-radius="8px 8px 0 0" mj-class="row" padding-top="30px">
            <mj-group>
                <mj-column width="40%">
                    <mj-text mj-class="heading">Products</mj-text>
                </mj-column>
                <mj-column width="60%">
                    <mj-button mj-class="number">Order 123456</mj-button>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column width="20%">
                    <mj-text mj-class="label">1 ×</mj-text>
                </mj-column>
                <mj-column width="55%">
                    <mj-text>Lorem ipsum</mj-text>
                </mj-column>
                <mj-column width="25%">
                    <mj-text align="right">$9.00</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column width="20%">
                    <mj-text mj-class="label">2 ×</mj-text>
                </mj-column>
                <mj-column width="55%">
                    <mj-text>Dolor sit amet</mj-text>
                </mj-column>
                <mj-column width="25%">
                    <mj-text align="right">$7.00</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column width="20%">
                    <mj-text mj-class="label">1 ×</mj-text>
                </mj-column>
                <mj-column width="55%">
                    <mj-text>Consectetur adipiscing</mj-text>
                </mj-column>
                <mj-column width="25%">
                    <mj-text align="right">$3.00</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>

        {{-- Total --}}
        <mj-section mj-class="total" padding-top="20px">
            <mj-group>
                <mj-column width="75%">
                    <mj-text mj-class="label">Subtotal</mj-text>
                </mj-column>
                <mj-column width="25%">
                    <mj-text align="right">$19.00</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="total">
            <mj-group>
                <mj-column width="75%">
                    <mj-text>Delivery</mj-text>
                </mj-column>
                <mj-column width="25%">
                    <mj-text align="right">$2.50</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="total">
            <mj-column>
                <mj-divider border-color="#c4c4c4" border-style="dashed" border-width="1px" padding="0" />
            </mj-column>
        </mj-section>
        <mj-section mj-class="total">
            <mj-group>
                <mj-column width="70%">
                    <mj-text mj-class="heading">Total</mj-text>
                </mj-column>
                <mj-column width="30%">
                    <mj-text align="right" mj-class="heading">$21.50</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="total">
            <mj-group>
                <mj-column vertical-align="middle" width="20%">
                    <mj-image
                        alt="Payment card"
                        src="{{ asset('images/mail/food-delivery/card.png') }}"
                        width="44px"
                    />
                </mj-column>
                <mj-column vertical-align="middle" width="80%">
                    <mj-text>Paid by card</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section border-radius="0 0 8px 8px" mj-class="total">
            <mj-column>
                <mj-text mj-class="small">
                    Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip.
                </mj-text>
            </mj-column>
        </mj-section>

        <mj-section padding="0">
            <mj-column>
                <mj-spacer height="15px" />
            </mj-column>
        </mj-section>

        {{-- Delivery --}}
        <mj-section border-radius="8px 8px 0 0" mj-class="row" padding-top="30px">
            <mj-group>
                <mj-column width="40%">
                    <mj-text mj-class="heading">Delivery</mj-text>
                </mj-column>
                <mj-column width="60%">
                    <mj-button mj-class="number">Delivery 123456</mj-button>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column width="20%">
                    <mj-text mj-class="label">From</mj-text>
                </mj-column>
                <mj-column width="80%">
                    <mj-text>Acme</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column width="20%">
                    <mj-text mj-class="label">To</mj-text>
                </mj-column>
                <mj-column width="80%">
                    <mj-text>123 Main Street</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section mj-class="row">
            <mj-group>
                <mj-column vertical-align="middle" width="20%">
                    <mj-image
                        alt="Bicycle"
                        src="{{ asset('images/mail/food-delivery/bicycle.png') }}"
                        width="44px"
                    />
                </mj-column>
                <mj-column vertical-align="middle" width="80%">
                    <mj-text>Delivered by John Doe</mj-text>
                </mj-column>
            </mj-group>
        </mj-section>
        <mj-section border-radius="0 0 8px 8px" mj-class="row">
            <mj-column>
                <mj-text mj-class="small">
                    Arrived at <b>12:55</b>, 25 minutes after you ordered.
                </mj-text>
            </mj-column>
        </mj-section>

        <mj-section padding="0">
            <mj-column>
                <mj-spacer height="15px" />
            </mj-column>
        </mj-section>

        {{-- Offer --}}
        <mj-section background-color="var(--theme-accent)" border-radius="8px" padding="0">
            <mj-column padding="30px" width="55%">
                <mj-text color="#ffffff" font-size="20px" font-weight="bold" line-height="30px">
                    Sed ut perspiciatis
                </mj-text>
                <mj-text color="#ffffff" padding="15px 0 20px">Nemo enim ipsam voluptatem quia voluptas sit.</mj-text>
                <mj-button
                    align="left"
                    background-color="#ffffff"
                    border-radius="8px"
                    color="var(--theme-primary)"
                    font-size="14px"
                    font-weight="bold"
                    href="https://example.com"
                    padding="0"
                >
                    Learn more
                </mj-button>
            </mj-column>
            <mj-column vertical-align="bottom" width="45%">
                <mj-image
                    align="center"
                    alt="Coupons"
                    src="{{ asset('images/mail/food-delivery/coupons.png') }}"
                    width="270px"
                />
            </mj-column>
        </mj-section>

        {{-- Contact --}}
        <mj-section padding="30px">
            <mj-column>
                <mj-text align="center" mj-class="small">
                    <b>Questions about your order?</b><br />
                    Write to
                    <a class="link" href="mailto:help@example.com">help@example.com</a> or call
                    <a class="link" href="tel:+15550100">+1 555 0100</a>.
                </mj-text>
            </mj-column>
        </mj-section>
    </mj-body>
</mjml>
