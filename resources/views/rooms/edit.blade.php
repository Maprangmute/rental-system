@extends('layouts.app')

@section('title', 'แก้ไขห้อง '.$room->room_number)

@section('content')
    <form method="POST" action="{{ route('rooms.update', $room) }}" class="rounded-md border border-zinc-200 bg-white p-5">
        @method('PUT')
        @include('rooms._form')
    </form>
@endsection
