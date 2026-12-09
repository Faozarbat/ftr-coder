@extends('draw.base')
@section('title', 'Masuk - Lucky Draw')

@section('content')
<div class="wrap" style="max-width:460px;padding-top:48px">
  <div class="card">
    <h2>Masuk Lucky Draw</h2>
    <p class="muted small" style="margin-top:0">Halaman {{ $to === 'admin' ? 'admin' : 'kontrol (tablet)' }}.</p>
    <form method="post" action="{{ route('draw.login.post') }}">
      @csrf
      <input type="hidden" name="to" value="{{ $to }}">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autofocus autocomplete="current-password">
      @error('password')<div class="err">{{ $message }}</div>@enderror
      <button class="btn red" style="width:100%;margin-top:14px" type="submit">Masuk</button>
    </form>
  </div>
</div>
@endsection
