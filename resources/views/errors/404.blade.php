@php
    $first = request()->segment(1);
    if (isset(config('edoors.locales')[$first]) && $first !== 'ro') { app()->setLocale($first); }
    $seo = \App\Services\Seo::build('', __('site.not_found_title'), null, null, ['indexable' => false]);
    $seo['alternates'] = [];
@endphp
@include('site.error', ['code' => 404, 'seo' => $seo])
