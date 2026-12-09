@extends('qrnatal.layout')

@section('content')
  @if($device)
    <p class="hello">Halo lagi, <b>{{ $device->name }}</b>.</p>
  @endif

  <div class="choice">
    <a class="tile red" href="{{ route('qrnatal.upload') }}">
      <span class="ico" aria-hidden="true">📸</span>
      <b>Upload foto dan video</b>
      <small>Bagikan momen Natal-mu</small>
    </a>
    <a class="tile green" href="{{ route('qrnatal.gallery') }}">
      <span class="ico" aria-hidden="true">🎄</span>
      <b>Lihat galeri</b>
      <small>Lihat dan unduh kenangan bersama</small>
    </a>
  </div>

  @include('qrnatal._rules')
@endsection
