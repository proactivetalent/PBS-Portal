@extends('portal.master')

@section('title', 'PBS Portal | Dashboard')
@section('meta_description', 'View and update your user profile, contact information, and preferences in the PBS Portal.')

@section('plugins.Datatables', true)

@section('content_header')
    @php($firstName = trim(explode(' ', trim((string) $user->name))[0] ?? ''))
    @include('portal.partials.page-header', [
        'eyebrow' => 'Dashboard',
        'title' => $firstName !== '' ? 'Welcome back, ' . $firstName : 'Dashboard',
        'subtitle' => 'What is active across your buildings. Select a card to open the full list.',
    ])
@stop

@php
    if(!$user->notifySettings) {$user->notifySettings()->create(); $user->load('notifySettings');}
    if(!$user->reminderSettings){ $user->reminderSettings()->create(); $user->load('reminderSettings');}
    if(!$user->summarySettings) {$user->summarySettings()->create(); $user->load('summarySettings');}
@endphp

@section('content')
    @php($propers = \DB::table('property_active_summary')->where('user_id',$user->id)->get())
    <section class="content">
        <div class="container-fluid">
            @include('portal.partials.dashboard-kpis', ['propers' => $propers, 'propertyCount' => $user->properties->count()])
            <div class="row">

                <div class="col-md-9">
                    <div class="card">
                        <div class="card-header p-2">
                            <ul class="nav nav-pills">
                                <li class="nav-item"><a class="nav-link active" href="#propertyList"
                                                        data-toggle="tab"><i class="fas fa-fw fa-clipboard-list"></i>
                                        Property List</a></li>
                                <li class="nav-item"><a class="nav-link" href="#manageproperty" data-toggle="tab"><i
                                                class="fas fa-fw fa-folder-plus"></i> Manage Properties</a></li>
                                <li class="nav-item"><a class="nav-link" href="#propertySummary" data-toggle="tab"><i
                                                class="fas fa-fw fa-file-contract"></i>Property Summary</a></li>
                                <li class="nav-item"><a class="nav-link" href="#settings" data-toggle="tab"><i
                                                class="fas fa-fw fa-users-cog"></i>Settings</a>
                                </li>
                            </ul>
                        </div><!-- /.card-header -->
                        <div class="card-body">
                            <div class="tab-content">
                                {{--                        PROPERTY LİST--}}
                                <div class="active tab-pane" id="propertyList">
                                    <h2 class="sr-only">Property List</h2>
                                    <!-- The timeline -->
                                    <div style="display: inline; float:right; width: 100%;">
                                        <table id="resultstable" data-order='[[ 0, "desc" ]]'
                                               class="table table-bordered table-striped" autosize="1"
                                               style="page-break-inside: avoid;margin: 20px 0px; border-collapse: collapse; width: 100%"
                                               width="100%"
                                               border="0" cellspacing="0" cellpadding="0" bgcolor="#bdc0c2">
                                            <thead>
                                            <tr>

                                                <th>ADDRESS</th>
                                                <th class="text-center" width="10%">Sync Status</th>
                                                <th class="text-center" width="10%">View</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($user->properties as $property)
                                                <tr>
                                                    <td>{{$property->getAddress()}}</td>
                                                    <td class="text-center">@if($property->sync_at)<span class="pr-pill pr-pill-ok"><i class="fas fa-check"></i> Up to date</span>@else<span class="pr-pill pr-pill-busy"><i class="fas fa-sync-alt fa-spin"></i> Syncing</span>@endif</td>
                                                    <td class="text-center">
                                                        <a href="{{route('singleBuildingProfile',['buildingid'=>$property->id])}}"><i
                                                                    class="fas fa-search"></i> </a></td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                            <tfoot>
                                            <tr>
                                                <th>ADDRESS</th>
                                                <th>Sync Status</th>
                                                <th>View</th>
                                            </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="tab-pane" id="manageproperty">
                                    <h2 class="sr-only">Manage Properties</h2>
                                    <div class="card-header p-2">
                                        <ul class="nav nav-pills">
                                            <li class="nav-item"><a class="nav-link active" href="#addwithaddress"
                                                                    data-toggle="tab"><i class="fas fa-map-marker-alt"></i>
                                                    Add by address</a></li>
                                            <li class="nav-item"><a class="nav-link" href="#addwithbinnumber"
                                                                    data-toggle="tab"><i class="fas fa-hashtag"></i>
                                                    Add by BIN</a>
                                            </li>
                                            <li class="nav-item"><a class="nav-link"
                                                                    href="{{route('addpropertyrequest')}}"
                                                                    target="_blank"><i class="fas fa-hands-helping"></i>
                                                    Ask PBS to add it</a>
                                            </li>
                                            <li class="nav-item"><a class="nav-link" href="#deleteproperty"
                                                                    data-toggle="tab"><i class="fas fa-minus-circle"></i>
                                                    Remove a building</a>
                                            </li>

                                        </ul>
                                    </div>
                                    <div class="card-body">
                                        <div class="tab-content">
                                            <div class="active tab-pane" id="addwithaddress">
                                                <div class="card card-secondary">
                                                    <div class="card-header">
                                                        <h3 class="card-title">Add a building by address</h3>
                                                    </div>
                                                    <!-- /.card-header -->
                                                    <div class="card-body">                                                        <div class="tab-container px-3">
                                                            <div class="form-widget" id="alert-subscribe-form">

                                                                <form id="PaneldenPropertyEkleme"
                                                                      action="include/form.php" autocomplete="off"
                                                                      class="nobottommargin" method="post">
                                                                    <div class="row">
                                                                        <div class="col-md-12 col-12">
                                                                            <label class="text-black-50 nobottommargin"
                                                                                   for="panel-boro"><span class="pr-step">1</span> Borough</label>
                                                                            <select class="form-control property-form-input"
                                                                                    name="panel-boro"
                                                                                    id="panel-boro"
                                                                                    style="width: 100%">
                                                                                <option value>Select a Borough</option>
                                                                                <option value="1">Manhattan</option>
                                                                                <option value="2">Bronx</option>
                                                                                <option value="3">Brooklyn</option>
                                                                                <option value="4">Queens</option>
                                                                                <option value="5">Staten Islands</option>
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-md-12 col-12">
                                                                            <label class="text-black-50 nobottommargin mt-3"
                                                                                   for="panel-house-no"><span class="pr-step">2</span> House number</label>
                                                                            <input class="form-control property-form-input"
                                                                                   id="panel-house-no"
                                                                                   name="panel-house-no" type="text"
                                                                                   value="">
                                                                        </div>
                                                                        <div class="col-sm-12">
                                                                            <label class="text-black-50 nobottommargin mt-3"
                                                                                   for="panel-street-name2"><span class="pr-step">3</span> Street name</label>
                                                                            <small class="form-text text-muted mt-0 mb-1">Choose the borough and house number first, then type at least 4 letters of the street and pick your building from the list.</small>
                                                                            <select class="form-control property-form-input"
                                                                                    id="panel-street-name2"
                                                                                    name="panel-street-name2"
                                                                                    style="width: 100%"></select>
                                                                        </div>
                                                                        <div class="col-12 mt-3">
                                                                            <div class="pr-selected" id="prSelectedAddress" hidden></div>
                                                                        </div>
                                                                        <div class="col-md-12 mt-3 clearfix">
                                                                            <button disabled id="subscribealertbtn"
                                                                                    class="btn btn-primary btn-block">
                                                                                <b>Add building</b></button>
                                                                            <small class="form-text text-muted text-center">Your plan is billed per building, so adding one updates your subscription.</small>

                                                                        </div>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="tab-pane" id="addwithbinnumber">
                                                <div class="card card-secondary">
                                                    <div class="card-header">
                                                        <h3 class="card-title">Add a building by BIN</h3>
                                                    </div>
                                                    <div class="card-body">                                                        <div class="row">
                                                            <div class="col-md-12 col-12">
                                                                <label class="text-black-50 nobottommargin"
                                                                       for="search-by-bin">BIN (Building Identification Number)</label>
                                                                <small class="form-text text-muted mt-0 mb-1">Type the 7-digit BIN from a DOB record or the city's BIS site, then pick the building.</small>
                                                                <select class="form-control property-form-input"
                                                                        id="search-by-bin"
                                                                        name="search-by-bin"
                                                                        style="width: 100%"></select>
                                                            </div>

                                                            <div class="col-12 mt-3">
                                                                <div class="pr-selected" id="prSelectedBin" hidden></div>
                                                            </div>
                                                            <div class="col-md-12 mt-3 clearfix">
                                                                <button id="addbybin" disabled
                                                                        class="btn btn-primary btn-block">
                                                                    <b>Add building</b></button>
                                                                <small class="form-text text-muted text-center">Your plan is billed per building, so adding one updates your subscription.</small>

                                                            </div>
                                                        </div>

                                                    </div>

                                                </div>
                                            </div>
                                            <div class="tab-pane" id="deleteproperty">
                                                <h3 class="sr-only">Remove a building</h3>
                                                <p class="text-muted small mb-0">Removing a building stops its alerts and lowers the building count on your plan. Its records stay with the city; you can add it again later.</p>
                                                <div style="display: inline; float:right; width: 100%;">
                                                    <table id="resultstable3" data-order='[[ 1, "desc" ]]'
                                                           class="table table-bordered table-striped" autosize="1"
                                                           style="page-break-inside: avoid;margin: 20px 0px; border-collapse: collapse; width: 100%"
                                                           width="100%"
                                                           border="0" cellspacing="0" cellpadding="0" bgcolor="#bdc0c2">
                                                        <thead>
                                                        <tr>

                                                            <th>ADDRESS</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach($user->properties as $property)
                                                            <tr>
                                                                <td> {{$property->getAddress()}}</td>
                                                                <td>
                                                                    <button class="btn btn-block btn-outline-danger btn-sm"
                                                                            type="button" style="width: 100%;"
                                                                            onclick="propertyDelete({{$property->id}})">
                                                                        <span class="hidden-xs hidden-sm">Remove </span><i
                                                                                class="fas fa-trash-alt"
                                                                                aria-hidden="true"></i>
                                                                    </button>
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                        <tfoot>
                                                        <tr>

                                                            <th>ADDRESS</th>
                                                            <th>Action</th>
                                                        </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- /.card -->
                                </div>
                                {{--                        PROPERTY SUMARY--}}
                                <div class="tab-pane" id="propertySummary">
                                    <h2 class="sr-only">Property Summary</h2>
                                    <!-- The timeline -->
                                    <div style="width: 100%;display: inline;">
                                        <div style="display: inline; float:right; width: 100%;">
                                            <a class="btn btn-success" href="{{route('downloadSummary')}}" role="button">Download Full Summary Report</a>
                                            <hr>
                                        </div>
                                        <div style="display: inline; float:right; width: 100%;">
                                            <table id="resultstable2" data-order='[[ 0, "desc" ]]'
                                                   class="table table-bordered table-striped" autosize="1"
                                                   style="page-break-inside: avoid;border-collapse: collapse; width: 100%;"
                                                   width="100%"
                                                   border="0" cellspacing="0" cellpadding="0" bgcolor="#bdc0c2">
                                                <thead>
                                                <tr>

                                                    <th>ADDRESS</th>
                                                    <th>DOB VIOL.</th>
                                                    <th>DOB COMP.</th>
                                                    <th>ECB HEAR.</th>
                                                    <th>ECB VIOL.</th>
                                                    <th>ECB PENA.</th>
                                                    <th>HPD VIOL.</th>
                                                    <th>HPD COMP.</th>
                                                    <th>HPD REPA.</th>
                                                    <th>311 SER.</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                {{-- $propers is loaded once at the top of the page (also feeds the summary cards) --}}
                                                @foreach($propers as $property)
                                                    <tr>
                                                        <td> {{$property->house_number}} {{$property->stname}} {{\App\Helpers\Helper::getBoroAbbr($property->boro)}}</td>
                                                        <td>
                                                            <a href="{{route('liveViolationSingle',['buildingid'=>$property->id])}}">{{$property->dob_violations_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('DOBcomplaintsSingle',['buildingid'=>$property->id])}}">{{$property->dob_complaints_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('ECBliveHearingsSingle',['buildingid'=>$property->id])}}">{{$property->ecb_hearings_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('ECBviolationsSingle',['buildingid'=>$property->id])}}">{{$property->ecb_violations_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('ECBviolationsSingle',['buildingid'=>$property->id])}}">
                                                                ${{$property->ecb_violations_penality}} </a>
                                                        </td>
                                                        <td>
                                                            <a href="{{route('HPDliveViolationsSingle',['buildingid'=>$property->id])}}">{{$property->hpd_violations_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('HPDcomplaintsSingle',['buildingid'=>$property->id])}}"> {{$property->hpd_complaints_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('HPDrepairsSingle',['buildingid'=>$property->id])}}"> {{$property->hpd_emergency_repairs_count}}
                                                                <i class="fas fa-search"></i> </a></td>
                                                        <td>
                                                            <a href="{{route('SERVICErequests311Single',['buildingid'=>$property->id])}}"> {{$property->service_requests311_count}}
                                                                <i class="fas fa-search"></i> </a></td>

                                                    </tr>
                                                @endforeach
                                                </tbody>
                                                <tfoot>
                                                <tr>
                                                    <th></th>
                                                    <th></th>
                                                    <th></th>
                                                    <th></th>
                                                    <th></th>
                                                    <th>$</th>
                                                    <th></th>
                                                    <th></th>
                                                    <th></th>
                                                    <th></th>
                                                </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                {{--                        SETTİNGS--}}
                                <div class="tab-pane" id="settings">
                                    <h2 class="sr-only">Settings</h2>
                                    <div class="card-header p-2">
                                        <ul class="nav nav-pills">
                                            <li class="nav-item"><a class="nav-link active" href="#notifications"
                                                                    data-toggle="tab">Alerts</a></li>
                                            <li class="nav-item"><a class="nav-link" href="#reminders"
                                                                    data-toggle="tab">Reminders</a>
                                            </li>
                                            {{--                                            <li class="nav-item"><a class="nav-link" href="#summary" data-toggle="tab">Summary</a>--}}
                                            {{--                                            </li>--}}
                                        </ul>
                                    </div><!-- /.card-header -->
                                    <div class="card-body">
                                        <div class="tab-content">
                                            <div class="active tab-pane" id="notifications">
                                                <h3 class="sr-only">Notification Settings</h3>
                                                <div class="card card-secondary">
                                                    <div class="card-header">
                                                        <h3 class="card-title"><i class="fas fa-bell mr-1"></i> How you get building alerts
                                                        </h3>
                                                    </div>
                                                    <!-- /.card-header -->
                                                    <div class="card-body">
                                                        <strong>Send my alerts by</strong> <br/>
                                                        <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="notificationsentby"
                                                                       value="email"
                                                                       autocomplete="off" {{$user->notifySettings->sent_by==="email"?"checked":""}}><i
                                                                        class="fas fa-mail-bulk"></i> Email
                                                            </label>
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="notificationsentby"
                                                                       value="app"
                                                                       autocomplete="off" {{$user->notifySettings->sent_by==="app"?"checked":""}}><i
                                                                        class="fas fa-mobile"></i>
                                                                App
                                                            </label>
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="notificationsentby"
                                                                       value="both"
                                                                       autocomplete="off" {{$user->notifySettings->sent_by==="both"?"checked":""}}><i
                                                                        class="fas fa-reply-all"></i> Both
                                                            </label>
                                                        </div>
                                                        <ul class="pr-choice-help">
                                                            <li><b>Email</b>: one summary email each morning (7 AM) with what changed at your buildings, plus an instant email for urgent items such as stop-work or vacate orders, FDNY violation orders, Class C HPD violations and hearings in the next 7 days.</li>
                                                            <li><b>App</b>: no alert emails. Updates stay in the portal and the PBS app.</li>
                                                            <li><b>Both</b>: the emails above, plus updates in the app.</li>
                                                        </ul>
                                                        @if(!in_array($user->notifySettings->sent_by, ['email', 'app', 'both'], true))
                                                            <p class="pr-choice-note"><i class="fas fa-info-circle"></i> You haven't picked yet, so you get the morning summary email only. Choose an option and save to change that.</p>
                                                        @endif
                                                        <hr>
                                                        <br/>
                                                        {{--                                                        <div id="notificationgroup">--}}
                                                        {{--                                                            <!-- Default inline 1-->--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}
                                                        {{--                                                                <input type="checkbox" name="dobnotification"--}}
                                                        {{--                                                                       class="custom-control-input"--}}
                                                        {{--                                                                       id="dobnotification" disabled {{$user->notifySettings->dob?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="dobnotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-city"></i>--}}
                                                        {{--                                                                        DOB</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="ecbnotification" name="ecbnotification"--}}
                                                        {{--                                                                       disabled {{$user->notifySettings->ecb?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="ecbnotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-pencil-ruler"></i>--}}
                                                        {{--                                                                        ECB</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="fdnynotification" name="fdnynotification"--}}
                                                        {{--                                                                       disabled {{$user->notifySettings->fdny?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="fdnynotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-fire-alt mr-1"></i>--}}
                                                        {{--                                                                        FDNY</strong> </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="hpdnotification" name="hpdnotification"--}}
                                                        {{--                                                                       disabled {{$user->notifySettings->hpd?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="hpdnotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-house-damage"></i>--}}
                                                        {{--                                                                        HPD</strong>--}}
                                                        {{--                                                                </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="inspectionnotification"--}}
                                                        {{--                                                                       name="inspectionnotification" disabled {{$user->notifySettings->inspections?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="inspectionnotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-fw fa-check"></i>--}}
                                                        {{--                                                                        Inspections</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="permitsnotification"--}}
                                                        {{--                                                                       name="permitsnotification" disabled {{$user->notifySettings->permits?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="permitsnotification">--}}
                                                        {{--                                                                    <strong><i class="fas fa-stream"></i>--}}
                                                        {{--                                                                        Permits</strong>--}}
                                                        {{--                                                                </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                        </div>--}}
                                                    </div>
                                                    <button id="editnotifications"
                                                            class="btn btn-secondary btn-block"><b>Change alert settings</b></button>
                                                    <button id="savenotifications"
                                                            class="btn btn-primary btn-block d-none"><b>Save alert settings</b></button>
                                                    <!-- /.card-body -->
                                                </div>
                                            </div>
                                            <div class="tab-pane" id="reminders">
                                                <h3 class="sr-only">Reminder Settings</h3>
                                                <div class="card card-secondary">
                                                    <div class="card-header">
                                                        <h3 class="card-title"><i class="fas fa-clock mr-1"></i> How you get deadline reminders
                                                        </h3>
                                                    </div>
                                                    <!-- /.card-header -->
                                                    <div class="card-body">
                                                        <strong>Send my reminders by</strong> <br/>
                                                        <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="remindersentby"
                                                                       value="email"
                                                                       autocomplete="off" {{$user->reminderSettings->sent_by==="email"?"checked":""}}><i
                                                                        class="fas fa-mail-bulk"></i> Email
                                                            </label>
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="remindersentby" value="app"
                                                                       autocomplete="off" {{$user->reminderSettings->sent_by==="app"?"checked":""}}><i
                                                                        class="fas fa-mobile"></i>
                                                                App
                                                            </label>
                                                            <label class="btn btn-secondary">
                                                                <input type="radio" name="remindersentby" value="both"
                                                                       autocomplete="off" {{$user->reminderSettings->sent_by==="both"?"checked":""}}><i
                                                                        class="fas fa-reply-all"></i> Both
                                                            </label>
                                                        </div>
                                                        <ul class="pr-choice-help">
                                                            <li><b>Email</b>: reminder emails ahead of boiler, facade and permit deadlines, and for inspections you added yourself.</li>
                                                            <li><b>App</b>: no reminder emails. Reminders stay in the portal and the PBS app.</li>
                                                            <li><b>Both</b>: reminder emails plus reminders in the app.</li>
                                                        </ul>
                                                        <hr>
                                                        <br/>
                                                        {{--                                                        <div id="remindergroup">--}}
                                                        {{--                                                            <!-- Default inline 1-->--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}
                                                        {{--                                                                <input type="checkbox" name="dobreminder"--}}
                                                        {{--                                                                       class="custom-control-input"--}}
                                                        {{--                                                                       id="dobreminder" disabled {{$user->reminderSettings->dob?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="dobreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-city"></i>--}}
                                                        {{--                                                                        DOB</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="ecbreminder" name="ecbreminder" disabled {{$user->reminderSettings->ecb?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="ecbreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-pencil-ruler"></i>--}}
                                                        {{--                                                                        ECB</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="fdnyreminder" name="fdnyreminder" disabled {{$user->reminderSettings->fdny?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="fdnyreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-fire-alt mr-1"></i>--}}
                                                        {{--                                                                        FDNY</strong> </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="hpdreminder" name="hpdreminder" disabled {{$user->reminderSettings->hpd?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="hpdreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-house-damage"></i>--}}
                                                        {{--                                                                        HPD</strong>--}}
                                                        {{--                                                                </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="inspectionreminder"--}}
                                                        {{--                                                                       name="inspectionreminder" disabled {{$user->reminderSettings->inspections?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="inspectionreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-fw fa-check"></i>--}}
                                                        {{--                                                                        Inspections</strong></label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                            <div class="custom-control custom-checkbox custom-control-inline">--}}

                                                        {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                                        {{--                                                                       id="permitsreminder"--}}
                                                        {{--                                                                       name="permitsreminder" disabled {{$user->reminderSettings->permits?"checked":""}}>--}}
                                                        {{--                                                                <label class="custom-control-label"--}}
                                                        {{--                                                                       for="permitsreminder">--}}
                                                        {{--                                                                    <strong><i class="fas fa-stream"></i>--}}
                                                        {{--                                                                        Permits</strong>--}}
                                                        {{--                                                                </label>--}}
                                                        {{--                                                            </div>--}}
                                                        {{--                                                        </div>--}}
                                                    </div>
                                                    <button id="editreminders"
                                                            class="btn btn-secondary btn-block"><b>Change reminder settings</b></button>
                                                    <button id="savereminders"
                                                            class="btn btn-primary btn-block d-none"><b>Save reminder settings</b></button>
                                                    <!-- /.card-body -->
                                                </div>
                                            </div>
                                            {{--                                            <div class="tab-pane" id="summary">--}}
                                            {{--                                                <div class="card card-secondary">--}}
                                            {{--                                                    <div class="card-header">--}}
                                            {{--                                                        <h3 class="card-title"><i class="fas fa-newspaper"></i> Summary--}}
                                            {{--                                                            Report</h3>--}}
                                            {{--                                                    </div>--}}

                                            {{--                                                    <!-- /.card-header -->--}}
                                            {{--                                                    <div class="card-body">--}}

                                            {{--                                                        <strong><i class="fas fa-clock"></i> Get reports by</strong>--}}
                                            {{--                                                        <br/>--}}
                                            {{--                                                        <div class="btn-group btn-group-toggle"--}}
                                            {{--                                                             data-toggle="buttons">--}}
                                            {{--                                                            <label class="btn btn-secondary">--}}
                                            {{--                                                                <input type="radio" name="summarysentby" value="email"--}}
                                            {{--                                                                       autocomplete="off" {{$user->summarySettings->sent_by==="email"?"checked":""}}><i--}}
                                            {{--                                                                        class="fas fa-mail-bulk"></i> Email--}}
                                            {{--                                                            </label>--}}
                                            {{--                                                            <label class="btn btn-secondary">--}}
                                            {{--                                                                <input type="radio" name="summarysentby" value="app"--}}
                                            {{--                                                                       autocomplete="off" {{$user->summarySettings->sent_by==="app"?"checked":""}}><i--}}
                                            {{--                                                                        class="fas fa-mobile"></i>--}}
                                            {{--                                                                App--}}
                                            {{--                                                            </label>--}}
                                            {{--                                                            <label class="btn btn-secondary">--}}
                                            {{--                                                                <input type="radio" name="summarysentby" value="both"--}}
                                            {{--                                                                       autocomplete="off" {{$user->summarySettings->sent_by==="both"?"checked":""}}><i--}}
                                            {{--                                                                        class="fas fa-reply-all"></i> Both--}}
                                            {{--                                                            </label>--}}
                                            {{--                                                        </div>--}}
                                            {{--                                                        <hr>--}}
                                            {{--                                                        <!-- Default inline 1-->--}}
                                            {{--                                                        <div class="form-group">--}}
                                            {{--                                                            <div class="custom-control custom-switch">--}}
                                            {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                            {{--                                                                       id="week1" {{$user->summarySettings->weekly?"checked":""}}>--}}
                                            {{--                                                                <label class="custom-control-label" for="week1">Weekly</label>--}}
                                            {{--                                                            </div>--}}
                                            {{--                                                            <div class="custom-control custom-switch">--}}
                                            {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                            {{--                                                                       id="month1" {{$user->summarySettings->monthly?"checked":""}}>--}}
                                            {{--                                                                <label class="custom-control-label" for="month1">Monthly</label>--}}
                                            {{--                                                            </div>--}}
                                            {{--                                                            <div class="custom-control custom-switch">--}}
                                            {{--                                                                <input type="checkbox" class="custom-control-input"--}}
                                            {{--                                                                       id="month3" {{$user->summarySettings->quarterly?"checked":""}}>--}}
                                            {{--                                                                <label class="custom-control-label" for="month3">Quarterly</label>--}}
                                            {{--                                                            </div>--}}
                                            {{--                                                        </div>--}}
                                            {{--                                                    </div>--}}
                                            {{--                                                    <button id="savereports"--}}
                                            {{--                                                       class="btn btn-primary btn-block"><b>Save Summary--}}
                                            {{--                                                            Options</b></button>--}}
                                            {{--                                                    <!-- /.card-body -->--}}
                                            {{--                                                </div>--}}
                                            {{--                                            </div>--}}
                                        </div>
                                    </div>
                                    <!-- /.card -->
                                </div>
                            </div>
                            <!-- /.tab-content -->
                        </div><!-- /.card-body -->
                    </div>
                    <!-- /.nav-tabs-custom -->
                </div>
                <!-- /.col -->
                <div class="col-md-3">

                    <!-- Profile Image -->
                    <div class="card card-primary">
                        <div class="card-body box-profile">
                            <div class="text-center">
                                <img class="profile-user-img img-fluid img-circle"
                                     src="{{$user->adminlte_image()}}"
                                     alt="User profile picture">
                            </div>
                            <div class="mt-2 text-center">
                                <button id="profilephoto" type="button" class="text-center btn btn-primary btn-sm">
                                    Change Profile Photo
                                </button>
                            </div>
                            <h3 class="profile-username text-center">{{$user->name}}</h3>
                            @if(Auth::check() && Auth::user()->hasRole('admin'))
                                <p class="text-center">
                                    <img width="50px" src="{{asset('images/others/PBSSTAFF.png')}}" alt="PBS Staff Badge">
                                </p>                            @else
                                <p class="text-center">@if($user->subscription() && $user->subscription()->stripe_price==="price_1HAytXCHIQPIgwSn9ZKMI4NF")
                                        <img width="50px" src="{{asset('images/others/gold.png')}}" alt="Gold Member Badge">
                                    @elseif($user->subscription() && $user->subscription()->stripe_price==="price_1H6CrcCHIQPIgwSnOHJIVdUk") <img
                                                width="50px" src="{{asset('images/others/bronze.png')}}" alt="Bronze Member Badge">
                                    @endif</p>
                            @endif

                            <p class="text-muted text-center">{{$user->email}}</p>
                            <p class="text-muted text-center">{{$user->company}}</p>
                            <p class="text-muted text-center">{{$user->address}}</p>
                            <p class="text-muted text-center">{{$user->contact_number}}</p>
                            <hr>                            @if(Auth::check() && (!Auth::user()->hasRole('admin')))
                                <h5> Subscription Info</h5>
                                <table width="100%">
                                    <tbody>
                                    <tr>
                                        <td width="25%">
                                            Status
                                        </td>
                                        <td>
                                            <b>{{ $user->subscription() ? Str::upper($user->subscription()->stripe_status) : 'NO SUBSCRIPTION' }}</b>
                                        </td>

                                    </tr>
                                    <tr>

                                        <td width="25%">
                                            Plan
                                        </td>
                                        <td width="25%">
                                            @if($user->subscription() && $user->subscription()->stripe_price==="price_1HAytXCHIQPIgwSn9ZKMI4NF")
                                                <b>Gold</b>
                                            @elseif($user->subscription() && $user->subscription()->stripe_price==="price_1H6CrcCHIQPIgwSnOHJIVdUk")
                                                <b>Bronze</b>
                                            @else <b>No Active Plan</b> @endif
                                        </td>
                                    </tr>
                                    <tr>

                                        <td width="25%">
                                            Ends
                                        </td>
                                        <td width="25%">
                                            <b>{{ $user->subscription() ? $user->subscription()->trial_ends_at : 'N/A' }}</b>
                                        </td>
                                    </tr>
                                    <tr>

                                        <td width="25%">
                                            Member since
                                        </td>
                                        <td width="25%">
                                            <b>  {{$user->created_at->isoformat('LL')}}</b>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            @endif

                            <ul class="list-group list-group-unbordered mb-3">
                                <li class="list-group-item">
                                    <b>Total Properties</b> <a class="float-right">{{$user->properties->count()}}</a>
                                </li>
                                <li class="list-group-item">
                                    <b>Balance</b> <a id="balance" class="float-right">0</a>
                                </li>
                                <li class="list-group-item">
                                    <b>Hearings</b> <a id="totalecb" class="float-right">0</a>
                                </li>
                            </ul>

                            <a href="#" id="editprofile" class="btn btn-secondary btn-block"><b>Edit Profile</b></a>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->

                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </div><!-- /.container-fluid -->
    </section>

@stop

@section('js')

    <script src="{{ asset('js/tagsinput.js') }}"></script>

    <script
            src="{{asset('js/components/typehead.js')}}"></script>
    <link href="{{asset('css/select2.min.css')}}" rel="stylesheet"/>
    <script src="{{asset('js/select2.full.min.js')}}"></script>
    <script>
        $('#editnotifications').on('click', function () {
            $('#savenotifications').removeClass('d-none');
            $('#editnotifications').addClass('d-none');
            $('div#notificationgroup').children().children().prop('disabled', false)
        });

        $('#savenotifications').on('click', function () {
            $('#editnotifications').removeClass('d-none');
            $('#savenotifications').addClass('d-none');
            $('div#notificationgroup').children().children().prop('disabled', true);

            var form = document.createElement("form");
            form.setAttribute("method", "post");
            form.setAttribute("action", '{{route('settings.notify.update')}}');
            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = $('meta[name="csrf-token"]').attr('content');
            form.appendChild(token);
            var notificationsentby = document.createElement('input');
            notificationsentby.type = 'hidden';
            notificationsentby.name = 'sent_by';
            notificationsentby.value = $('input[name=notificationsentby]:checked').val();
            form.appendChild(notificationsentby);
            var dobnotification = document.createElement('input');
            dobnotification.type = 'hidden';
            dobnotification.name = 'dob';
            dobnotification.value = $('#dobnotification').is(':checked');
            form.appendChild(dobnotification);
            var ecbnotification = document.createElement('input');
            ecbnotification.type = 'hidden';
            ecbnotification.name = 'ecb';
            ecbnotification.value = $('#ecbnotification').is(':checked');
            form.appendChild(ecbnotification);
            var fdnynotification = document.createElement('input');
            fdnynotification.type = 'hidden';
            fdnynotification.name = 'fdny';
            fdnynotification.value = $('#fdnynotification').is(':checked');
            form.appendChild(fdnynotification);
            var hpdnotification = document.createElement('input');
            hpdnotification.type = 'hidden';
            hpdnotification.name = 'hpd';
            hpdnotification.value = $('#hpdnotification').is(':checked');
            form.appendChild(hpdnotification);
            var inspectionnotification = document.createElement('input');
            inspectionnotification.type = 'hidden';
            inspectionnotification.name = 'inspections';
            inspectionnotification.value = $('#inspectionnotification').is(':checked');
            form.appendChild(inspectionnotification);
            var permitsnotification = document.createElement('input');
            permitsnotification.type = 'hidden';
            permitsnotification.name = 'permits';
            permitsnotification.value = $('#permitsnotification').is(':checked');
            form.appendChild(permitsnotification);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
        $('#editreminders').on('click', function () {
            $('#savereminders').removeClass('d-none');
            $('#editreminders').addClass('d-none');
            $('div#remindergroup').children().children().prop('disabled', false);
        });

        $('#savereminders').on('click', function () {
            $('#editreminders').removeClass('d-none');
            $('#savereminders').addClass('d-none');
            $('div#remindergroup').children().children().prop('disabled', true);

            var form = document.createElement("form");
            form.setAttribute("method", "post");
            form.setAttribute("action", '{{route('settings.reminder.update')}}');
            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = $('meta[name="csrf-token"]').attr('content');
            form.appendChild(token);
            var remindersentby = document.createElement('input');
            remindersentby.type = 'hidden';
            remindersentby.name = 'sent_by';
            remindersentby.value = $('input[name=remindersentby]:checked').val();
            form.appendChild(remindersentby);
            var dobreminder = document.createElement('input');
            dobreminder.type = 'hidden';
            dobreminder.name = 'dob';
            dobreminder.value = $('#dobreminder').is(':checked');
            form.appendChild(dobreminder);
            var ecbreminder = document.createElement('input');
            ecbreminder.type = 'hidden';
            ecbreminder.name = 'ecb';
            ecbreminder.value = $('#ecbreminder').is(':checked');
            form.appendChild(ecbreminder);
            var fdnyreminder = document.createElement('input');
            fdnyreminder.type = 'hidden';
            fdnyreminder.name = 'fdny';
            fdnyreminder.value = $('#fdnyreminder').is(':checked');
            form.appendChild(fdnyreminder);
            var hpdreminder = document.createElement('input');
            hpdreminder.type = 'hidden';
            hpdreminder.name = 'hpd';
            hpdreminder.value = $('#hpdreminder').is(':checked');
            form.appendChild(hpdreminder);
            var inspectionreminder = document.createElement('input');
            inspectionreminder.type = 'hidden';
            inspectionreminder.name = 'inspections';
            inspectionreminder.value = $('#inspectionreminder').is(':checked');
            form.appendChild(inspectionreminder);
            var permitsreminder = document.createElement('input');
            permitsreminder.type = 'hidden';
            permitsreminder.name = 'permits';
            permitsreminder.value = $('#permitsreminder').is(':checked');
            form.appendChild(permitsreminder);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });

        $('#savereports').on('click', function () {

            var form = document.createElement("form");
            form.setAttribute("method", "post");
            form.setAttribute("action", '{{route('settings.summary.update')}}');
            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = $('meta[name="csrf-token"]').attr('content');
            form.appendChild(token);
            var summarysentby = document.createElement('input');
            summarysentby.type = 'hidden';
            summarysentby.name = 'sent_by';
            summarysentby.value = $('input[name=summarysentby]:checked').val();
            form.appendChild(summarysentby);
            var weeklysummary = document.createElement('input');
            weeklysummary.type = 'hidden';
            weeklysummary.name = 'weekly';
            weeklysummary.value = $('#week1').is(':checked');
            form.appendChild(weeklysummary);
            var monthlysummary = document.createElement('input');
            monthlysummary.type = 'hidden';
            monthlysummary.name = 'monthly';
            monthlysummary.value = $('#month1').is(':checked');
            form.appendChild(monthlysummary);
            var quarterlysummary = document.createElement('input');
            quarterlysummary.type = 'hidden';
            quarterlysummary.name = 'quarterly';
            quarterlysummary.value = $('#month3').is(':checked');
            form.appendChild(quarterlysummary);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });


    </script>

    <script>
        function propertyDelete(id) {
            Swal.fire({
                title: 'Remove this building?',
                text: "It will be removed from your list, its alerts will stop, and your plan's building count will go down.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, remove it'
            }).then((result) => {
                if (result.value) {

                    var route = "{{route('delete.single.property.from.user')}}";
                    var token = $('meta[name="csrf-token"]').attr('content');
                    $.post(route, {id: id, _token: token})
                        .done(function (data) {
                            if (data === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    text: 'Successfully Removed',
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                                location.reload();
                            } else if (data === 'fail') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Oops...',
                                    text: data,
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    text: 'An error occured.!',
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                            }
                        })
                        .fail(function () {
                            Swal.fire({
                                icon: 'error',
                                text: 'An error occured.!',
                                showConfirmButton: false,
                                timer: 1000
                            });
                        });
                    return false;
                }
            });
        }
    </script>

    <script>
        $(document).ready(function () {
            // function toogle(b){b.value=(b.value=="ON")?"OFF":"ON";}


            $('#addPropertyButton').on('click', function () {
                console.log("call add new prop modal");
            });


            var elem = $("#PanelPropertyListesi");
            elem.tagsinput({
                itemValue: 'id',
                itemText: 'text',
                tagClass: 'bootstrap-tagsinput badge big label label-danger'
            });


            $("#PaneldenPropertyEkleme").submit(function (e) {
                e.preventDefault();
                if ($("#PanelPropertyListesi").val()) {
                    var route = "{{ route('add.property.to.user') }}";
                    var properties = $("#PanelPropertyListesi").tagsinput("items");
                    var token = $('meta[name="csrf-token"]').attr('content');
                    $.post(route, {properties: properties, _token: token})
                        .done(function (data) {
                            if (data === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    text: 'Successfully Added',
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                                table1.ajax.reload();
                                $("#PanelPropertyListesi").tagsinput("removeAll");
                                $("#PanelPropertyListesi").val('');
                                $('#target').toggle();
                            } else if (data === 'Email already in use.') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Oops...',
                                    text: data,
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    text: 'An error occured.!',
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                            }
                        })
                        .fail(function () {
                            Swal.fire({
                                icon: 'error',
                                text: 'An error occured.!',
                                showConfirmButton: false,
                                timer: 1000
                            });
                        });
                    return false;
                }
                Swal.fire({
                    text: 'You did not add any property!',
                    showConfirmButton: false,
                    timer: 1000
                });
                return false;
            });
        });        function PanelAddProperty() {
            var boroelm = $("#panel-boro");
            var boroContainer = boroelm.next('.select2-container');
            var housenoelm = $('#panel-house-no');
            var streetnameelm = $('#panel-street-name');
            if (!boroelm.val()) {
                boroContainer.find('.select2-selection').css('borderColor', "red").css('borderWidth', '2px');
            } else {
                boroContainer.find('.select2-selection').css('borderColor', '#a2acaa').css('borderWidth', '1px');
            }

            if (!housenoelm.val()) {
                housenoelm.css('borderColor', "red").css('borderWidth', '2px');
                //return false;
            } else {
                housenoelm.css('borderColor', '#a2acaa').css('borderWidth', '1px');
            }

            if (!streetnameelm.val()) {
                streetnameelm.css('borderColor', "red").css('borderWidth', 2);
                //    return false;
            } else {
                streetnameelm.css('borderWidth', 0);
            }

            if (boroelm.val() && housenoelm.val() && streetnameelm.val()) {

                var elem = $("#PanelPropertyListesi");
                // Selecting the input element and get its value
                var boro = boroelm.find(":selected").text();

                var house = housenoelm.val();
                var street = streetnameelm.val();
                var lng = elem.tagsinput("items").length;
                var tagsinputici = lng + 1 + "    -  " + streetnameelm.data('active').bin + " | " + house + ", " + street + ", " + boro;


                // Displaying the value

                // confirm('Do you want to save the form ??');

                Swal.fire({
                    title: 'Successfull!',
                    text: 'Your property is added to list.',
                    icon: 'success',
                    showConfirmButton: false,
                    timer: 1000
                });
                elem.tagsinput('add', {
                    id: streetnameelm.data('active').bin,
                    house: house,
                    street: streetnameelm.data('active').stname,//street,
                    text: tagsinputici
                });
                elem.val(JSON.stringify(elem.tagsinput("items")));
                housenoelm.val('');
                streetnameelm.val('');
                boroelm.val('').trigger('change');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Please fill the form correctly!',
                    showConfirmButton: false,
                    timer: 1000
                });
            }
        }

    </script>

    <script>
        var route = "{{ route('property.search.ac') }}";

        // Initialize Borough dropdown with Select2
        $('#panel-boro').select2({
            width: '100%',
            containerCssClass: 'property-form-input',
            dropdownCssClass: 'property-form-dropdown'
        });

        $('#panel-street-name2').select2({
            width: 'resolve',
            minimumInputLength: 4,
            language: {
                inputTooShort: function () { return 'Type at least 4 letters of the street name'; },
                noResults: function () { return 'No match. Check the borough and house number, then try again.'; },
                searching: function () { return 'Searching NYC addresses…'; }
            },
            containerCssClass: 'property-form-input',
            dropdownCssClass: 'property-form-dropdown',
            ajax: {
                type: 'POST',
                url: route,

                dataType: 'json',
                data: function (params) {
                    var borough = $("#panel-boro").val();
                    var house = $('#panel-house-no').val();

                    var token = $('meta[name="csrf-token"]').attr('content');
                    if (borough && house && params.term.length > 3) {
                        var query = {
                            borough: borough, house: house, term: params.term, _token: token
                        };
                        return query;
                    } else {
                        return false;
                    }
                },
                processResults: function (data) {
                    // Transforms the top-level key of the response object from 'items' to 'results'
                    var data2 = $.map(data, function (obj) {
                        obj.id = obj.bin; // replace pk with your identifier
                        obj.text = obj.bin + ": " + (obj.lhnd.trim() === obj.hhnd.trim() ? obj.lhnd.trim() : obj.lhnd.trim() + " to " + obj.hhnd.trim()) + " - " + obj.stname; // replace pk with your identifier

                        return obj;
                    });
                    return {
                        results: data2
                    };
                }
                // Additional AJAX parameters go here; see the end of this chapter for the full code of this example
            }
        });


        $('#panel-street-name2').on('select2:select', function (e) {
            var data = e.params.data;
            console.log(data);            var boroelm = $("#panel-boro");
            var boroContainer = boroelm.next('.select2-container');
            var housenoelm = $('#panel-house-no');
            var streetnameelm = $('#panel-street-name2');
            var streetnameContainer = streetnameelm.next('.select2-container');
            
            if (!boroelm.val()) {
                boroContainer.find('.select2-selection').css('borderColor', "red").css('borderWidth', '2px');
            } else {
                boroContainer.find('.select2-selection').css('borderColor', '#a2acaa').css('borderWidth', '1px');
            }

            if (!housenoelm.val()) {
                housenoelm.css('borderColor', "red").css('borderWidth', '2px');
                //return false;
            } else {
                housenoelm.css('borderColor', '#a2acaa').css('borderWidth', '1px');
            }

            if (!streetnameelm.val()) {
                streetnameContainer.find('.select2-selection').css('borderColor', "red").css('borderWidth', '2px');
                //    return false;
            } else {
                streetnameContainer.find('.select2-selection').css('borderColor', '#a2acaa').css('borderWidth', '1px');
            }

            if (boroelm.val() && housenoelm.val() && streetnameelm.val()) {

                var elem = $("#PanelPropertyListesi");
                // Selecting the input element and get its value
                var boro = boroelm.find(":selected").text();
                var house = housenoelm.val();
                var street = data.stname;
                //var lng = elem.tagsinput("items").length;
                var tagsinputici = data.bin + " | " + house + ", " + street + ", " + boro;


                // Displaying the value

                // confirm('Do you want to save the form ??');

                // Swal.fire({
                //         title: 'Successfull!',
                //         text: 'Your property is added to list.',
                //         icon: 'success',
                //         showConfirmButton: false,
                //         timer: 1000
                //     }
                // );
                window.selecteddata = {
                    id: data.bin,
                    house: house,
                    street: street,
                    zipcode: data.zipcode,
                    text: tagsinputici,
                };

                $('#subscribealertbtn').removeAttr('disabled');
                $('#prSelectedAddress').prop('hidden', false)
                    .html('<i class="fas fa-check-circle"></i> Ready to add: <b></b>')
                    .find('b').text(house + ' ' + street + ', ' + boro + ' (BIN ' + data.bin + ')');

                // housenoelm.val('');
                // streetnameelm.val('');
                // boroelm.val('').trigger('change');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Please fill the form correctly!',
                    showConfirmButton: false,
                    timer: 1000
                });
            }

        });

        $('#subscribealertbtn').on('click', function (e) {
            var route = "{{ route('add.property.to.user') }}";
            var properties = [window.selecteddata];
            var token = $('meta[name="csrf-token"]').attr('content');
            $.post(route, {properties: properties, _token: token})
                .done(function (data) {
                    if (data === 'success') {
                        Swal.fire({
                            icon: 'success',
                            text: 'Successfully Added',
                            showConfirmButton: false,
                            timer: 1000
                        });
                        $('#search-by-bin').empty();
                        $('#addbybin').attr('disabled', 'disabled');
                        location.reload();
                    } else if (data === 'Email already in use.') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: data,
                            showConfirmButton: false,
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            text: 'An error occured.!',
                            showConfirmButton: false,
                            timer: 1000
                        });
                    }
                })
                .fail(function () {
                    Swal.fire({
                        icon: 'error',
                        text: 'An error occured.!',
                        showConfirmButton: false,
                        timer: 1000
                    });
                });
            return false;
        });
    </script>

    <script>
        // Add by BIN: this tab's search box and button were never wired up.
        // Uses the existing BIN lookup and the same add request as "Add by address".
        $('#search-by-bin').select2({
            width: '100%',
            minimumInputLength: 7,
            language: {
                inputTooShort: function () { return 'Type the full 7-digit BIN'; },
                noResults: function () { return 'No building found for that BIN.'; },
                searching: function () { return 'Looking up BIN…'; }
            },
            ajax: {
                type: 'POST',
                url: "{{ route('property.searchbybin.ac') }}",
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {bin: $.trim(params.term), _token: $('meta[name="csrf-token"]').attr('content')};
                },
                processResults: function (data) {
                    var seen = {};
                    var results = $.map(data, function (obj) {
                        if (seen[obj.bin + obj.stname]) return null;
                        seen[obj.bin + obj.stname] = true;
                        var lo = $.trim(obj.lhnd || ''), hi = $.trim(obj.hhnd || '');
                        obj.id = obj.bin;
                        obj.house = lo;
                        obj.text = obj.bin + ': ' + (lo === hi || !hi ? lo : lo + ' to ' + hi) + ' - ' + obj.stname;
                        return obj;
                    });
                    return {results: results};
                }
            }
        });

        $('#search-by-bin').on('select2:select', function (e) {
            var d = e.params.data;
            var boroNames = {1: 'Manhattan', 2: 'Bronx', 3: 'Brooklyn', 4: 'Queens', 5: 'Staten Island'};
            window.selectedBinData = {
                id: d.bin,
                house: d.house,
                street: d.stname,
                zipcode: d.zipcode,
                text: d.bin + ' | ' + d.house + ', ' + d.stname + ', ' + (boroNames[d.boro] || '')
            };
            $('#addbybin').removeAttr('disabled');
            $('#prSelectedBin').prop('hidden', false)
                .html('<i class="fas fa-check-circle"></i> Ready to add: <b></b>')
                .find('b').text(d.house + ' ' + d.stname + (boroNames[d.boro] ? ', ' + boroNames[d.boro] : '') + ' (BIN ' + d.bin + ')');
        });

        $('#addbybin').on('click', function (e) {
            e.preventDefault();
            if (!window.selectedBinData) return false;
            var $btn = $(this).attr('disabled', 'disabled');
            $.post("{{ route('add.property.to.user') }}", {properties: [window.selectedBinData], _token: $('meta[name="csrf-token"]').attr('content')})
                .done(function (data) {
                    if (data === 'success') {
                        Swal.fire({icon: 'success', text: 'Successfully Added', showConfirmButton: false, timer: 1000});
                        location.reload();
                    } else {
                        Swal.fire({icon: 'error', text: data || 'An error occured.!', showConfirmButton: false, timer: 1500});
                        $btn.removeAttr('disabled');
                    }
                })
                .fail(function () {
                    Swal.fire({icon: 'error', text: 'An error occured.!', showConfirmButton: false, timer: 1500});
                    $btn.removeAttr('disabled');
                });
            return false;
        });
    </script>

    {{--    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@9"></script>--}}
    {{--    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/@sweetalert2/theme-dark@3/dark.css">--}}
    <script>
        var profilephoto = document.getElementById("profilephoto");
        var editsummarize = document.getElementById("editsummarize");
        var editprofile = document.getElementById("editprofile");
        var editnotifications = document.getElementById("editnotifications");
        profilephoto.onclick = async function () {
            const {value: file} = await Swal.fire({
                title: 'Select image',
                input: 'file',
                inputAttributes: {
                    'id': 'image',
                    'accept': 'image/*',
                    'aria-label': 'Upload your profile picture'
                }
            });

            if (file) {
                const reader = new FileReader()
                reader.onload = (e) => {
                    var formData = new FormData();
                    var file = $('.swal2-file')[0].files[0];
                    formData.append("image", file);
                    $.ajax({
                        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                        method: 'post',
                        url: "{{route('profile.update')}}",
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function (resp) {
                            Swal.fire({
                                title: 'Your uploaded picture',
                                imageUrl: e.target.result,
                                imageAlt: 'The uploaded picture'
                            }).then()
                            {
                                location.reload();
                            }
                        },
                        error: function () {
                            Swal.fire({type: 'error', title: 'Oops...', text: 'Something went wrong!'})
                        }
                    });
                }
                reader.readAsDataURL(file)
            }
        }
        editprofile.onclick = async function () {
            const {value: val} = await Swal.fire({
                title: '<strong>Profile update</strong>',
                icon: 'info',
                html: '<table class="table table-bordered table-striped"><thead><tr>' +
                    '<th>Value Option</th><th>New Value</th></tr></thead><tbody>' +
                    '<tr><td>User Name</td><td>{{$user->name}}</td></tr>' +
                    '<tr><td>Email</td><td><input placeholder="{{$user->email}}" type="text" id="email"></td></tr>' +
                    '<tr><td>Company</td><td><input placeholder="{{$user->company}}" type="text" id="company"></td></tr>' +
                    '<tr><td>Address</td><td><input placeholder="{{$user->address}}" type="text" id="address"></td></tr>' +
                    '<tr><td>Phone Number</td><td><input placeholder="{{$user->contact_number}}" type="text" id="phone"></td></tr>' +
                    '</tbody></table>',

                showCloseButton: true,
                showConfirmButton: true,
                showCancelButton: true,
                showLoaderOnConfirm: true,
                focusConfirm: false,
                confirmButtonText:
                    '<i class="fa fa-thumbs-up"></i> Save!',
                confirmButtonAriaLabel: 'Thumbs up, great!',
                cancelButtonText:
                    '<i class="fa fa-thumbs-down"></i> Cancel',
                cancelButtonAriaLabel: 'Thumbs down'
            });

            if (val) {
                var formData = new FormData();
                var email = $('#email').val();
                var phone = $('#phone').val();
                var company = $('#company').val();
                var address = $('#address').val();
                if (email) {
                    formData.append("email", email);
                }
                if (phone) {
                    formData.append("phone", phone);
                }
                if (company) {
                    formData.append("company", company);
                }
                if (address) {
                    formData.append("address", address);
                }
                $.ajax({
                    headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                    method: 'post',
                    url: "{{route('profile.update')}}",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (resp) {
                        Swal.fire({
                            title: 'Your information updated.',
                        }).then()
                        {
                            location.reload();
                        }
                    },
                    error: function () {
                        Swal.fire({type: 'error', title: 'Oops...', text: 'Something went wrong!'})
                    }
                });
            }
        };
        $(function () {
            $('#resultstable').DataTable({
                "paging": true,
                "lengthChange": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": true,
                "responsive": true,
                "pageLength": 50,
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

            $('#resultstable3').DataTable({
                "paging": true,
                "lengthChange": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": true,
                "responsive": true,
                "pageLength": 50,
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
            $('#resultstable2').DataTable({
                "paging": true,
                "lengthChange": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": true,
                "responsive": true,
                "pageLength": 50,

                "footerCallback": function (row, data, start, end, display) {
                    var api = this.api(), data;

                    // converting to interger to find total
                    var intVal = function (i) {
                        return typeof i === 'string' ?
                            i.replace(/[\$,]/g, '') * 1 :
                            typeof i === 'number' ?
                                i : 0;
                    };

                    // computing column Total of the complete result
                    var total0 = api
                        .column(1)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);

                    var total1 = api
                        .column(2)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);

                    var total2 = api
                        .column(3)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);

                    var total3 = api
                        .column(4)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);

                    var total4 = api
                        .column(5)
                        .data()
                        .reduce(function (a, b) {
                            return "$ " + (intVal(a) + intVal($.parseHTML(b)[0].text)).toFixed(2);
                        }, 0);
                    var total5 = api
                        .column(6)
                        .data()
                        .reduce(function (a, b) {
                            return (intVal(a) + intVal($.parseHTML(b)[0].text));
                        }, 0);
                    var total6 = api
                        .column(7)
                        .data()
                        .reduce(function (a, b) {
                            return (intVal(a) + intVal($.parseHTML(b)[0].text));
                        }, 0);
                    var total7 = api
                        .column(8)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);
                    var total8 = api
                        .column(9)
                        .data()
                        .reduce(function (a, b) {
                            return intVal(a) + intVal($.parseHTML(b)[0].text);
                        }, 0);


                    // Update footer by showing the total with the reference of the column index
                    $(api.column(0).footer()).html('Total');
                    $(api.column(1).footer()).html(total0);
                    $(api.column(2).footer()).html(total1);
                    $(api.column(3).footer()).html(total2);
                    $('#totalecb').html(total2);
                    $(api.column(4).footer()).html(total3);
                    $(api.column(5).footer()).html(total4);
                    $('#balance').html(total4);
                    $(api.column(6).footer()).html(total5);
                    $(api.column(7).footer()).html(total6);
                    $(api.column(8).footer()).html(total7);
                    $(api.column(9).footer()).html(total8);
                },
                "processing": true,
                "serverSide": false,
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
