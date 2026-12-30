@extends('panou.layout')
@section('title', 'Conținut')
@section('content')
<h1>Conținut</h1>
<table class="p-tabel"><thead><tr><th>Pagină</th><th>Adresă</th><th>Tip</th><th>Stare</th><th>HU</th><th>EN</th><th>Editat local</th></tr></thead><tbody>
@foreach ($pages as $pg)<tr><td><a href="{{ route('panou.pages.edit', $pg) }}">{{ $pg->tr('title', 'ro') }}</a>@if($pg->legal_review) <span class="p-eticheta">de verificat juridic</span>@endif</td><td>/{{ $pg->path }}{{ $pg->path ? '/' : '' }}</td><td>{{ $pg->template }}</td><td>{{ ['published' => 'publicat', 'draft' => 'ciornă', 'retired' => 'retras'][$pg->status] ?? $pg->status }}</td><td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $pg->translationState('hu')) }}</td><td>{{ str_replace(['lipsa', 'ciorna'], ['lipsă', 'ciornă'], $pg->translationState('en')) }}</td><td>{{ $pg->locally_edited_at?->format('d.m.Y') ?? '—' }}</td></tr>@endforeach
</tbody></table>
@endsection
