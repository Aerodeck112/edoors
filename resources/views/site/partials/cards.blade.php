@foreach ($products as $p)
<li>@include('site.partials.card', ['p' => $p])</li>
@endforeach
