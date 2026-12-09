<!-- BLOCK: SOCIAL LINKS -->
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'align' => $block['align'], 'padding' => '20px 30px 20px 30px'])
@foreach($block['links'] as $link)
<a href="{{ $link['url'] }}" target="_blank" rel="noopener" style="color: {{ $theme['anchor_color'] ?? '#1e88e5' }}; white-space: nowrap;">{{ $link['label'] }}</a>@if(! $loop->last) &nbsp;|&nbsp; @endif
@endforeach
@include('vb-email-templates::email.parts._block_close')
