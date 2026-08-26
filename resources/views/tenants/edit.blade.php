@extends('layouts.app')

@section('title', 'แก้ไขผู้เช่า')

@section('content')
    <form method="POST" action="{{ route('tenants.update', $tenant) }}" class="rounded-md border border-zinc-200 bg-white p-5">
        @method('PUT')
        @include('tenants._form')
    </form>
@endsection
