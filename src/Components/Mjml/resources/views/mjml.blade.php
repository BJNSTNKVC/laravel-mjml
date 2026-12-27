@use('Illuminate\Support\Arr')
{{ $start }}<!doctype html>
<html
    lang="{{ $lang }}"
    dir="{{ $dir }}"
    xmlns="http://www.w3.org/1999/xhtml"
    xmlns:v="urn:schemas-microsoft-com:vml"
    xmlns:o="urn:schemas-microsoft-com:office:office"
>
    <head>
        <title>{{ $title() }}</title>
        <!--[if !mso]><!-->
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <!--<![endif]-->
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <style type="text/css">
            #outlook a { padding: 0; }
            body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
            table, td { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
            img { border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
            p { display: block; margin: 13px 0; }
        </style>
        <!--[if mso]>
            <noscript>
                <xml>
                    <o:OfficeDocumentSettings>
                        <o:AllowPNG/>
                        <o:PixelsPerInch>96</o:PixelsPerInch>
                    </o:OfficeDocumentSettings>
                </xml>
            </noscript>
        <![endif]-->
        <!--[if lte mso 11]>
            <style type="text/css">
                .mj-outlook-group-fix { width: 100% !important; }
            </style>
        <![endif]-->
        @if($fonts !== [])
            <!--[if !mso]><!-->
            @foreach($fonts as $font)
                <link href="{{ $font }}" rel="stylesheet" type="text/css">
            @endforeach
            <style type="text/css">
                @foreach($fonts as $font)
                    @@import url({!! $font !!});
                @endforeach
            </style>
            <!--<![endif]-->
        @endif
        @if($queries !== [])
            <style type="text/css">
                @@media only screen and (min-width:{{ $breakpoint }}) {
                    @foreach($queries as $rule => $classes)
                        .{{ Arr::join($classes, ', .') }} {{ $rule }}
                    @endforeach
                }
            </style>
            <style media="screen and (min-width:{{ $breakpoint }})">
                @foreach($queries as $rule => $classes)
                    .moz-text-html .{{ Arr::join($classes, ', .moz-text-html .') }} {{ $rule }}
                @endforeach
            </style>
            @if($owa === 'desktop')
                <style type="text/css">
                    @foreach($queries as $rule => $classes)
                        [owa] .{{ Arr::join($classes, ', .') }} {{ $rule }}
                    @endforeach
                </style>
            @endif
        @endif
        @if($componentStyles !== [])
            <style type="text/css">
                @foreach($componentStyles as $style)
                    {{ $style }}
                @endforeach
            </style>
        @endif
        @if($tagStyles !== [])
            <style type="text/css">
                @foreach($tagStyles as $style)
                    {{ $style }}
                @endforeach
            </style>
        @endif
        {{ $head }}
    </head>
    {{ $body }}
</html>
