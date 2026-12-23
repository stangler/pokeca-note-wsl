@extends('layouts.app', ['title' => $page['title'] . ' - ポケカ素人の勉強ノート'])

@section('content')
  <div>{!! $page['html'] !!}</div>

  @if (! empty($contactFormUrl))
    <p><a href="{{ $contactFormUrl }}">連絡フォーム</a></p>
  @endif
@endsection
