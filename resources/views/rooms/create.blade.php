@extends('layouts.app')

@section('title', 'เพิ่มห้อง')

@section('content')
    <form method="POST" action="{{ route('rooms.store') }}" class="rounded-md border border-zinc-200 bg-white p-5">
        @include('rooms._form')
    </form>
@endsection
