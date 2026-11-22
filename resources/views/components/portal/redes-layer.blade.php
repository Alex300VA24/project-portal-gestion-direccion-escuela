@props(['color' => 'rgba(125,229,186,.10)', 'mask' => null])
<svg aria-hidden="true" focusable="false" class="redes-layer" style="color:{{ $color }};@if ($mask)-webkit-mask-image:{{ $mask }};mask-image:{{ $mask }};@endif"><rect width="100%" height="100%" fill="url(#redes)"/></svg>
