@extends('portal.master')

@section('title', 'PBS Portal | DOB AHV Permits')
@section('meta_description', 'Track and manage After Hours Variance (AHV) permits for your properties in the PBS Portal.')

@section('plugins.Datatables', true)

@section('content_header')
    @include('portal.partials.page-header', ['eyebrow' => 'DOB', 'title' => 'DOB AHV Permits', 'subtitle' => 'Track and manage After Hours Variance (AHV) permits for your properties.'])
@stop

@section('content')


    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">DOB AHV Permits</h3>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <table id="resultstable" data-order='[[ 2, "desc" ]]' class="table table-bordered table-striped"
                               autosize="1"
                               style="page-break-inside: avoid;margin: 20px 0px; border-collapse: collapse; width: 100%"
                               width="100%"
                               border="0" cellspacing="0" cellpadding="0" bgcolor="#bdc0c2">


                            <thead>
                            <tr>
                                <th>ADDRESS</th>
                                <th>Job #</th>
                                <th>Work Type</th>
                                <th>Filing Date</th>
                                <th>Issue Date</th>
                                <th>Status</th>
                                <th>Expire Date</th>
                                <th>Company</th>
                                <th>Name</th>
                                <th>License</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($properties as $property)
                                @foreach($property->dobPermits as $item)
                                    <tr>
                                        <td> {{$property->house_number}} {{$property->stname}}</td>
                                        <td>{{$item->job__}}</td>
                                        <td>{{$item->work_type}}</td>
                                        <td>{{$item->filingDate()}}</td>
                                        <td>{{$item->issuanceDate()}}</td>
                                        <td>{{$item->permit_status}}</td>
                                        <td>{{$item->expirationDate()}}</td>
                                        <td>{{$item->permittee_s_business_name}}</td>
                                        <td>{{$item->permittee_s_first_name}} {{$item->permittee_s_last_name}}</td>
                                        <td>{{$item->permittee_s_license__}}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <th>ADDRESS</th>
                                <th>Job #</th>
                                <th>Work Type</th>
                                <th>Filing Date</th>
                                <th>Issue Date</th>
                                <th>Status</th>
                                <th>Expire Date</th>
                                <th>Company</th>
                                <th>Name</th>
                                <th>License</th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                    <!-- /.card-body -->
                </div>
                <!-- /.card -->
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop

@section('js')
    <!-- page script -->
    <script>
        $(function () {
            $('#resultstable').DataTable({
                "paging": true,
                "lengthChange": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": true,
                "responsive":true,
                buttons: [
                    {
                        extend: 'copyHtml5',
                        text: '<i class="fas fa-copy" style="font-size: 1.2em;"></i>',
                        titleAttr: 'Copy'
                    },
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel" style="font-size: 1.2em;"></i>',
                        titleAttr: 'Excel'
                    },
                    {
                        extend: 'csvHtml5',
                        text: '<i class="fas fa-file-alt" style="font-size: 1.2em;"></i>',
                        titleAttr: 'CSV'
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf" style="font-size: 1.2em;"></i>',
                        titleAttr: 'PDF'
                    }
                ],
                dom: "<'row'<'col-sm-12 col-md-4'l><'col-sm-12 col-md-4 text-center'B><'col-sm-12 col-md-4'f>>" +
                    "<'row'<'col-sm-12'tr>><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

            });
        });
    </script>
@stop
