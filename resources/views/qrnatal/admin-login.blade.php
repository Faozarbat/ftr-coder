@extends('qrnatal.layout')
@section('title', 'Admin - ' . config('qrnatal.title'))

@section('content')
  <div class="card">
    <h2>Masuk admin</h2>
    <form method="post" action="{{ route('qrnatal.admin.login') }}">
      @csrf
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autofocus autocomplete="current-password">
      @error('password')<div class="err">{{ $message }}</div>@enderror
      <button class="btn red block" type="submit">Masuk</button>
    </form>
  </div>
@endsection
