<section class="p-card"><h2>Versiuni anterioare</h2>
  <ul class="p-lista">@forelse ($revisions as $r)
    <li>{{ $r->created_at?->format('d.m.Y H:i') }} · {{ $r->reason }}
      <form method="post" action="{{ route('panou.revisions.restore', $r) }}" class="p-inline" data-confirma="Restaurezi această versiune? Versiunea curentă se păstrează în istoric.">@csrf<button class="p-leg" type="submit">Restaurează</button></form></li>
  @empty<li>Nicio versiune anterioară. Conținutul este cel importat.</li>@endforelse</ul></section>
