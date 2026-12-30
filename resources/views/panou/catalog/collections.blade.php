@extends('panou.layout')
@section('title', 'Colecții')
@section('content')
<p><a href="{{ route('panou.products.index') }}">‹ Catalog</a></p>
<h1>Colecții</h1>
<table class="p-tabel"><thead><tr><th>Colecție</th><th>Adresă</th><th>Produse</th><th>Stare</th><th>HU</th><th>EN</th></tr></thead><tbody>
@foreach ($collections as $c)<tr><td><a href="{{ route('panou.collections.edit', $c) }}">{{ $c->tr('name', 'ro') }}</a></td><td>/{{ $c->path }}/</td><td>{{ $c->products_count }}</td><td>{{ ['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'][$c->status] ?? $c->status }}</td><td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $c->translationState('hu')) }}</td><td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $c->translationState('en')) }}</td></tr>@endforeach
</tbody></table>
@endsection
