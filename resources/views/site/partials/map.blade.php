@php $c = \App\Support\Settings::contact(); $q = rawurlencode($c['showroom_address']); @endphp
<div class="harta" data-harta="https://www.google.com/maps?q={{ $q }}&amp;output=embed">
  <div>
    <p><strong>{{ $c['showroom_address'] }}</strong></p>
    <p>{{ __('site.map_consent') }}</p>
    <p><button type="button" class="btn btn--contur" data-harta-incarca>{{ __('site.load_map') }}</button>
       <a class="btn" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $q }}" rel="noopener" data-ev="traseu">{{ __('site.route_to_showroom') }}</a></p>
  </div>
</div>
