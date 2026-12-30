@php $c = \App\Support\Settings::contact(); $fid = 'cerere-'.\Illuminate\Support\Str::random(5); $selected = $selected ?? null; @endphp
<section class="cerere" data-cerere data-pas="1" aria-label="{{ __('form.aria') }}">
  <div class="cerere__vizual pe-verde" aria-hidden="true">
    <div class="cerere__scena"><div class="cerere__toc"><div class="cerere__foaie"></div></div></div>
    <div><strong>{{ __('form.visual_title') }}</strong><p>{{ __('form.visual_sub') }}</p></div>
  </div>
  <div class="cerere__panou">
    <div class="cerere__cap" data-cerere-cap>
      <div><h2>{{ $formTitle ?? __('form.title') }}</h2><p>{{ __('form.subtitle') }}</p></div>
      <div class="cerere__contor" aria-live="polite"><span class="sr" data-cerere-pas-text>{{ __('form.step', ['n' => 1, 'total' => 4]) }}</span><span aria-hidden="true"><span data-cerere-nr>1</span>/4</span></div>
    </div>
    <div class="cerere__progres" aria-hidden="true"><span></span></div>

    <form method="post" action="{{ route(app()->getLocale().'.lead.store') }}" novalidate data-cerere-form>
      @csrf
      <input type="hidden" name="idempotency_key" value="">
      <input type="hidden" name="source_title" value="{{ $seo['title'] ?? '' }}">
      <input type="hidden" name="source_url" value="{{ url()->current() }}">
      @if ($selected)<input type="hidden" name="product_id" value="{{ $selected->id }}">@endif
      <div class="capcana" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      @if ($selected)
        <div class="selectie">@if($selected->mainMedia)<img src="{{ $selected->mainMedia->best(480) }}" alt="" width="36" height="64">@endif<span>{{ __('form.has_selection') }} <strong>{{ $selected->fullName() }}</strong></span></div>
      @endif

      <fieldset class="pas" data-pas="1">
        <legend>{{ __('form.q1') }}</legend><p class="pas__indiciu">{{ __('form.q1_hint') }}</p>
        <div class="optiuni" data-grup>
          @foreach (__('form.counts') as $key => [$label, $hint])
            <label class="optiune"><input type="radio" name="door_count" value="{{ $key }}" required><span class="optiune__cutie"><b>{{ $label }}</b><small>{{ $hint }}</small></span></label>
          @endforeach
        </div>
      </fieldset>
      <fieldset class="pas" data-pas="2" hidden>
        <legend>{{ __('form.q2') }}</legend><p class="pas__indiciu">{{ __('form.q2_hint') }}</p>
        <div class="optiuni optiuni--2" data-grup>
          @foreach (__('form.styles') as $key => [$label, $hint])
            <label class="optiune"><input type="radio" name="door_style" value="{{ $key }}" required><span class="optiune__cutie"><b>{{ $label }}</b><small>{{ $hint }}</small></span></label>
          @endforeach
        </div>
      </fieldset>
      <fieldset class="pas" data-pas="3" hidden>
        <legend>{{ __('form.q3') }}</legend><p class="pas__indiciu">{{ __('form.q3_hint') }}</p>
        <div class="optiuni optiuni--2" data-grup>
          @foreach (__('form.services') as $key => [$label, $hint])
            <label class="optiune"><input type="radio" name="service_type" value="{{ $key }}" required><span class="optiune__cutie"><b>{{ $label }}</b><small>{{ $hint }}</small></span></label>
          @endforeach
        </div>
        <div class="rand rand--1"><label class="camp"><span>{{ __('form.location') }} <small>({{ __('form.required') }})</small></span>
          <input type="text" name="location" placeholder="{{ __('form.location_ph') }}" required autocomplete="address-level2" maxlength="160"></label></div>
      </fieldset>
      <fieldset class="pas" data-pas="4" hidden>
        <legend>{{ __('form.q4') }}</legend><p class="pas__indiciu">{{ __('form.q4_hint') }}</p>
        <div class="rand">
          <label class="camp"><span>{{ __('form.name') }} <small>({{ __('form.required') }})</small></span><input type="text" name="name" placeholder="{{ __('form.name_ph') }}" required autocomplete="name" maxlength="160"></label>
          <label class="camp"><span>{{ __('form.phone') }} <small>({{ __('form.required') }})</small></span><input type="tel" name="phone" placeholder="{{ __('form.phone_ph') }}" required autocomplete="tel" inputmode="tel" maxlength="22" pattern="[0-9+\(\)\s.\-]{7,22}"></label>
        </div>
        <div class="rand">
          <label class="camp"><span>{{ __('form.email') }} <small>({{ __('form.optional') }})</small></span><input type="email" name="email" placeholder="{{ __('form.email_ph') }}" autocomplete="email" inputmode="email" maxlength="190"></label>
          <label class="camp"><span>{{ __('form.contact_time') }}</span><select name="contact_time">@foreach (__('form.times') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></label>
        </div>
        <label class="camp"><span>{{ __('form.message') }} <small>({{ __('form.optional') }})</small></span><textarea name="message" rows="3" maxlength="3000" placeholder="{{ __('form.message_ph') }}"></textarea></label>
        <label class="acord"><input type="checkbox" name="gdpr" value="1" required><span>{!! __('form.consent', ['link' => '<a href="'.e(\App\Support\Urls::path('politica-de-confidentialitate')).'" target="_blank" rel="noopener">'.e(__('form.consent_link')).'</a>']) !!}</span></label>
        <label class="acord"><input type="checkbox" name="marketing" value="1"><span>{{ __('form.marketing') }}</span></label>
      </fieldset>

      <div class="cerere__actiuni">
        <button type="button" class="btn btn--contur" data-cerere-inapoi hidden>{{ __('form.back') }}</button>
        <button type="button" class="btn spre-dreapta" data-cerere-inainte>{{ __('form.next') }}</button>
        <button type="submit" class="btn spre-dreapta" data-cerere-trimite hidden>{{ __('form.submit') }}</button>
      </div>
      <p class="mesaj-form" role="alert" data-cerere-mesaj></p>
      <noscript><p class="nota">{{ $c['phone_display'] }} · {{ $c['email'] }}</p></noscript>
    </form>

    <div class="succes" data-cerere-succes hidden tabindex="-1" role="status">
      <div class="succes__bifa" aria-hidden="true">✓</div>
      <h3>{{ __('form.success_title') }}</h3>
      <p>{{ __('form.success_text') }}</p>
      <button type="button" class="btn btn--contur" data-cerere-reia>{{ __('form.restart') }}</button>
    </div>
  </div>
</section>
