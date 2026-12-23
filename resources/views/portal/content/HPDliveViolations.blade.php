@extends('portal.master')

@section('title', 'PBS Portal | HPD Violations')
@section('meta_description', 'View and manage HPD violations and compliance issues for your properties in the PBS Portal.')

@section('plugins.Datatables', true)

@section('content_header')
    @include('portal.partials.page-header', ['eyebrow' => 'HPD', 'title' => 'HPD Violations', 'subtitle' => 'View and manage HPD violations and compliance issues for your properties.'])
@stop

@section('content')


    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">HPD Violations</h3>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <table id="resultstable" data-order='[[ 1, "desc" ]]'
                               class="table table-bordered table-striped"
                               autosize="1"
                               style="page-break-inside: avoid;margin: 20px 0px; border-collapse: collapse; width: 100%"
                               width="100%"
                               border="0" cellspacing="0" cellpadding="0" bgcolor="#bdc0c2">
                            <thead>
                            <tr>
                                <th>ADDRESS</th>
                                <th>Nov Issued Date</th>
                                <th>Apartment</th>
                                <th>Violation #</th>
                                <th>Class</th>
                                <th>Current Status</th>
                                <th>Nov Description</th>
                                <th>Violation Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($properties as $property)
                                @foreach($property->hpdViolations as $item)
                                    <tr>
                                        <td>{{$property->house_number}} {{$property->stname}}</td>
                                        <td>{{$item->novissuedDate()}}</td>
                                        <td>{{$item->apartment}}</td>
                                        <td>{{$item->violationid}}</td>
                                        <td>{{$item->class}}</td>
                                        <td>{{$item->currentstatus}}</td>
                                        <td>{{$item->novdescription}}</td>
                                        <td>{{$item->violationstatus}}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr>
                                <th>ADDRESS</th>
                                <th>Nov Issued Date</th>
                                <th>Apartment</th>
                                <th>Violation #</th>
                                <th>Class</th>
                                <th>Current Status</th>
                                <th>Nov Description</th>
                                <th>Violation Status</th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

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
        var table;
        $(function () {
            table = $('#resultstable').DataTable({
                "paging": true,
                "lengthChange": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": true,
                "responsive": true,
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

            function filterfunc(e, dt, node, config) {
                dt.buttons('filter:name').active(false);
                this.active(true);
                var filter = node[0].innerText;
                if (filter === "ALL") filter = "";
                dt.columns().search("");
                dt.columns(7).search(filter).draw();

            }

            var filterbuttons = new $.fn.dataTable.Buttons(table, {
                buttons: [
                    {
                        name: "filter",
                        text: '<b>ALL</b>',
                        action: function (e, dt, node, config) {
                            table.buttons('filter:name').active(false);
                            this.active(true);
                            dt.columns().search("");
                            dt.columns(7).search("").draw();
                        },


                    },
                    {
                        name: "filter",
                        text: '<b>OPEN</b>',
                        action: function (e, dt, node, config) {
                            table.buttons('filter:name').active(false);
                            this.active(true);
                            dt.columns().search("");
                            dt.columns(7).search("OPEN").draw();
                        }
                    },
                    {
                        name: "filter",
                        text: '<b>CLOSED</b>',
                        action: function (e, dt, node, config) {
                            table.buttons('filter:name').active(false);
                            this.active(true);
                            dt.columns().search("");
                            dt.columns(7).search("CLOSE").draw();
                        }
                    },
                ]
            });
            table.buttons('filter:name').nodes().removeClass('btn-secondary').addClass('btn-outline-secondary btn-flat m-1');
            table.button("button:contains('OPEN')").trigger();
            $('<div class="row mb-3"></div>').append($(filterbuttons.container().addClass('col-12'))).prependTo($(table.table().container()));

        });

    </script>
@stop
