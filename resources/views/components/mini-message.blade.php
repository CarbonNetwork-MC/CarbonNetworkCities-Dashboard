{{-- A name or line of an item as it looks in Cities. The background is dark, because most colors are made for that. --}}
@props(['text'])

<span {{ $attributes->class('inline-block max-w-full truncate rounded bg-gray-950 px-2 py-0.5 text-white') }}>@foreach (App\Support\MiniMessage::parse($text) ?? [['text' => $text, 'style' => '']] as $part)<span style="{{ $part['style'] }}">{{ $part['text'] }}</span>@endforeach</span>
