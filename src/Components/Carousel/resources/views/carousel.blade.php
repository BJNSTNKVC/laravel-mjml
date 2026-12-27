<!--[if !mso]><!-->
<div class="mj-carousel">
    @foreach($images as $image)
        <input
            @if($loop->first) checked="checked" @endif
            class="mj-carousel-radio {{ $name }}-radio {{ $name }}-radio-{{ $loop->iteration }}"
            id="{{ $name }}-radio-{{ $loop->iteration }}"
            name="{{ $radio }}"
            style="display: none; mso-hide: all;"
            type="radio"
        >
    @endforeach
    <div
        class="mj-carousel-content {{ $name }}-content"
        style="display: table; width: 100%; table-layout: fixed; text-align: center; font-size: 0px;"
    >
        @if($hasThumbnails)
            @foreach($images as $image)
                @include('mjml::carousel-thumbnail', ['number' => $loop->iteration])
            @endforeach
        @endif
        <table
            border="0"
            cellpadding="0"
            cellspacing="0"
            class="mj-carousel-main"
            role="presentation"
            style="caption-side: top; display: table-caption; table-layout: fixed; width: 100%;"
            width="100%"
        >
            <tbody>
                <tr>
                    @include('mjml::carousel-icons', ['direction' => 'previous', 'icon' => $previousIcon])
                    <td style="padding: 0px;">
                        <div class="mj-carousel-images">
                            @foreach($images as $image)
                                {{ $image }}
                            @endforeach
                        </div>
                    </td>
                    @include('mjml::carousel-icons', ['direction' => 'next', 'icon' => $nextIcon])
                </tr>
            </tbody>
        </table>
    </div>
</div>
<!--<![endif]-->
@if($images !== [])
    <!--[if mso]>
        {{ $images[0] }}
    <![endif]-->
@endif
