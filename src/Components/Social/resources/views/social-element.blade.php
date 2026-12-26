<tr @isset($cssClass) class="{{ $cssClass }}" @endisset>
    @if($iconPosition === 'left')
        @include('mjml::social-icon')
        @include('mjml::social-text')
    @else
        @include('mjml::social-text')
        @include('mjml::social-icon')
    @endif
</tr>
