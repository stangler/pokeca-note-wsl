@extends('layouts.app', ['title' => '管理ログイン - ポケカ素人の勉強ノート'])

@section('content')
  <h1>管理ログイン</h1>

  @if ($errors->any())
    <ul role="alert">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  @endif

  <form method="POST" action="{{ route('admin.login.submit') }}">
    @csrf
    <p>
      <label for="password">管理者パスワード</label><br>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </p>
    <button type="submit">ログイン</button>
  </form>
@endsection
