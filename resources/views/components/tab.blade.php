@props(['href', 'aktif' => false])

<a href="{{ $href }}" @if ($aktif) aria-current="true" @endif {{ $attributes->class(['-mb-px inline-flex min-h-12 items-center border-b-3 px-0.5 font-medium whitespace-nowrap', 'border-zaitun-tua' => $aktif, 'border-transparent text-redup hover:text-zaitun-tua' => ! $aktif]) }}>{{ $slot }}</a>
