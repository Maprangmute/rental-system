@extends('layouts.app')

@section('title', 'เพิ่มผู้เช่า')

@section('content')
    <form method="POST" action="{{ route('tenants.store') }}" class="rounded-md border border-zinc-200 bg-white p-5">
        @include('tenants._form')
    </form>
@endsection
