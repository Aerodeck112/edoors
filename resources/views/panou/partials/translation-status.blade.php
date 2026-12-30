@can('translations.edit')
<fieldset class="p-grup"><legend>Starea traducerilor</legend>
  <p class="p-nota">O pagină în maghiară sau engleză apare în Google doar după ce traducerea este marcată «aprobat». Până atunci se afișează cu textul românesc și fără indexare.</p>
  @foreach (['hu' => 'Maghiară', 'en' => 'Engleză'] as $l => $n)
    <label class="p-camp"><span>{{ $n }}</span><select name="translation_status[{{ $l }}]">@foreach (['lipsa' => 'lipsă', 'ciorna' => 'ciornă', 'aprobat' => 'aprobat'] as $k => $t)<option value="{{ $k }}" @selected($model->translationState($l) === $k)>{{ $t }}</option>@endforeach</select></label>
  @endforeach
</fieldset>
@endcan
