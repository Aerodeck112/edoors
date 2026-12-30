<form class="reapelare" method="post" action="{{ route(app()->getLocale().'.lead.callback') }}" data-reapelare novalidate>
  @csrf
  <h2>{{ __('form.callback_title') }}</h2>
  <p>{{ __('form.callback_text') }}</p>
  <input type="hidden" name="idempotency_key" value=""><input type="hidden" name="source_title" value="{{ $seo['title'] ?? '' }}"><input type="hidden" name="source_url" value="{{ url()->current() }}">
  <div class="capcana" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="rand">
    <label class="camp"><span>{{ __('form.name') }}</span><input type="text" name="name" required autocomplete="name" maxlength="160"></label>
    <label class="camp"><span>{{ __('form.phone') }}</span><input type="tel" name="phone" required autocomplete="tel" inputmode="tel" maxlength="22"></label>
  </div>
  <label class="acord"><input type="checkbox" name="gdpr" value="1" required><span>{!! __('form.consent', ['link' => '<a href="'.e(\App\Support\Urls::path('politica-de-confidentialitate')).'" target="_blank" rel="noopener">'.e(__('form.consent_link')).'</a>']) !!}</span></label>
  <button type="submit" class="btn">{{ __('form.callback_submit') }}</button>
  <p class="mesaj-form" role="alert" data-mesaj>@if (session('lead_success')){{ session('lead_success') }}@endif</p>
</form>
