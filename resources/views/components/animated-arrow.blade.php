{{-- From Uiverse.io by benjimich - https://uiverse.io/benjimich/wonderful-penguin-4
     MIT License, Copyright (c) benjimich (Benjamin) --}}
@props([
  'direction' => 'right',
  'size' => 'default',
])

<span {{ $attributes->merge(['class' => "sb-arrow-art sb-arrow-art--{$direction} sb-arrow-art--{$size}"]) }} aria-hidden="true">
  @for($row = 1; $row <= 7; $row++)
    <span class="sb-arrow-line sb-arrow-line--{{ $row }}">
      @for($dot = 0; $dot < 4; $dot++)
        <span class="sb-arrow-dot"></span>
      @endfor
    </span>
  @endfor
</span>
