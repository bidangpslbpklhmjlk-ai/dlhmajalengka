{{-- Halaman dashboard utama yang merangkai semua tab konten. --}}
@extends('layouts.app')

@section('content')
@include('partials.tab-form')
@include('partials.tab-history')
@include('partials.tab-monthly')
@include('partials.tab-analytics')
@endsection
