@extends('portal.master')

@section('title', 'PBS Portal | Proactive Building Solutions')
@section('meta_description', 'PBS Portal for property management, alerts, and more.')

@section('content_header')
    @php($adminTitle = trim(strip_tags($__env->yieldContent('template_title'))))
    @include('portal.partials.page-header', ['eyebrow' => 'Admin', 'title' => $adminTitle !== '' ? $adminTitle : 'Admin', 'subtitle' => ''])
@stop

@section('css')
    @yield('template_linked_css')
@stop


@section('js')
    @include('laravelusers::scripts.toggleText')
    @yield('template_scripts')
    <script>
        function checkChanged() {
            $(".btn-save").show();
        }
    </script>
@stop
