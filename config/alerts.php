<?php

use App\Models;

/*
|--------------------------------------------------------------------------
| Alerts (digest + critical instant)
|--------------------------------------------------------------------------
|
| mode:
|   off    - record nothing, send nothing (same as the pause since 2026-10-14)
|   dryrun - record changes and build every email, but write them to
|            storage/app/alerts-dryrun/ instead of sending
|   live   - send
|
| Records collected before this system was switched on (the old
| alert_collector table) are never sent.
|
*/

return [

    'mode' => env('ALERTS_MODE', 'off'),

    // A "new" record older than this (by its own issue/filing date) is shown
    // in the portal but never emailed.
    'max_age_days' => (int) env('ALERTS_MAX_AGE_DAYS', 14),

    // Daily digest time and timezone.
    'digest_time' => env('ALERTS_DIGEST_TIME', '07:00'),
    'timezone' => 'America/New_York',

    // Instant (critical) alerts: at most one email per building per hour,
    // nothing between these hours (they wait for the morning).
    'instant_per_building_minutes' => 60,
    'quiet_hours' => ['start' => '21:00', 'end' => '07:00'],

    // Safety cap: a member who would get more alert emails than this in one
    // day is paused for the rest of the day and logged for review.
    'max_emails_per_user_per_day' => (int) env('ALERTS_MAX_EMAILS_PER_DAY', 10),

    // Safety cap: a single run that would send more than this sends nothing.
    'max_emails_per_run' => (int) env('ALERTS_MAX_EMAILS_PER_RUN', 300),

    // Comma-separated addresses. In live mode only these get mail.
    // Read here (not with env() at send time) so it still applies when the
    // configuration is cached.
    'only_to' => (string) env('ALERTS_ONLY_TO', ''),

    // Keep writing to the legacy alert_collector table (only the old
    // SendAlerts command reads it). Off by default so it stops growing.
    'legacy_collector' => (bool) env('ALERTS_LEGACY_COLLECTOR', false),

    'from_name' => env('ALERTS_FROM_NAME', 'PBS Alerts'),

    // Honour per-agency on/off flags in user_notify_settings / user_reminder_settings,
    // but only on rows where the member chose them in Settings
    // (agency_flags_set_at is set). Older rows carry flags nobody picked.
    'respect_agency_flags' => (bool) env('ALERTS_RESPECT_AGENCY_FLAGS', true),

    /*
    | Per dataset: label shown in emails, agency, the member setting flag that
    | controls it (dob, ecb, fdny, hpd, inspections, permits; null = always),
    | the record's own date field (for the age filter) and up to two fields
    | used as the one-line description.
    */
    'datasets' => [
        Models\DobViolations::class => ['label' => 'DOB violation', 'agency' => 'DOB', 'flag' => 'dob', 'date' => 'issue_date', 'detail' => ['violation_type', 'description']],
        Models\DobComplaints::class => ['label' => 'DOB complaint', 'agency' => 'DOB', 'flag' => 'dob', 'date' => 'date_entered', 'detail' => ['complaint_category', 'status']],
        Models\DobCertOccupancy::class => ['label' => 'Certificate of occupancy', 'agency' => 'DOB', 'flag' => 'dob', 'date' => 'c_o_issue_date', 'detail' => ['job_type']],
        Models\EcbViolations::class => ['label' => 'ECB/OATH violation', 'agency' => 'ECB/OATH', 'flag' => 'ecb', 'date' => 'issue_date', 'detail' => ['violation_description', 'ecb_violation_status']],
        Models\OathHearings::class => ['label' => 'OATH hearing', 'agency' => 'ECB/OATH', 'flag' => 'ecb', 'date' => 'violation_date', 'detail' => ['hearing_status', 'hearing_result']],
        Models\FdnyActiveViolOrders::class => ['label' => 'FDNY violation order', 'agency' => 'FDNY', 'flag' => 'fdny', 'date' => null, 'detail' => ['vio_law_desc', 'vio_desc']],
        Models\FdnyCertOfFitness::class => ['label' => 'FDNY certificate of fitness', 'agency' => 'FDNY', 'flag' => 'fdny', 'date' => null, 'detail' => ['cof_type']],
        Models\FdnyInspections::class => ['label' => 'FDNY inspection', 'agency' => 'FDNY', 'flag' => 'inspections', 'date' => 'last_visit_dt', 'detail' => ['last_insp_stat']],
        Models\HpdViolations::class => ['label' => 'HPD violation', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'novissueddate', 'detail' => ['class', 'novdescription']],
        Models\HpdRepairVacateOrders::class => ['label' => 'HPD repair/vacate order', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'vacate_effective_date', 'detail' => ['vacate_type', 'primary_vacate_reason']],
        Models\HpdHousingLitigations::class => ['label' => 'HPD litigation', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'caseopendate', 'detail' => ['casetype', 'casestatus']],
        Models\HpdEmergencyRepairs::class => ['label' => 'HPD emergency repair', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'omocreatedate', 'detail' => ['worktypegeneral']],
        Models\HpdEmergencyRepairsCharges::class => ['label' => 'HPD repair charge', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'invoicedate', 'detail' => []],
        Models\HpdDwellingRegistrations::class => ['label' => 'HPD registration', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => 'lastregistrationdate', 'detail' => []],
        Models\HpdRegistrationsContacts::class => ['label' => 'HPD registration contact', 'agency' => 'HPD', 'flag' => 'hpd', 'date' => null, 'detail' => ['type']],
        Models\DobNowSafetyBoiler::class => ['label' => 'Boiler inspection', 'agency' => 'DOB', 'flag' => 'inspections', 'date' => 'inspection_date', 'detail' => ['report_status']],
        Models\DobNowFacadeFilings::class => ['label' => 'Facade (FISP) filing', 'agency' => 'DOB', 'flag' => 'inspections', 'date' => 'filing_date', 'detail' => ['current_status']],
        Models\DotSidewalkInspections::class => ['label' => 'Sidewalk inspection', 'agency' => 'DOT', 'flag' => 'inspections', 'date' => 'inspection_date', 'detail' => []],
        Models\DotSidewalkCorrespondences::class => ['label' => 'Sidewalk notice', 'agency' => 'DOT', 'flag' => null, 'date' => 'date_received', 'detail' => []],
        Models\DobPermits::class => ['label' => 'DOB permit', 'agency' => 'DOB', 'flag' => 'permits', 'date' => 'filing_date', 'detail' => ['permit_type', 'permit_status']],
        Models\DobNowApprovedPermits::class => ['label' => 'DOB NOW permit', 'agency' => 'DOB', 'flag' => 'permits', 'date' => 'issued_date', 'detail' => ['work_type', 'job_description']],
        Models\DobNowElectricalPermits::class => ['label' => 'Electrical permit', 'agency' => 'DOB', 'flag' => 'permits', 'date' => 'filing_date', 'detail' => ['filing_status']],
        Models\DobNowElevatorPermits::class => ['label' => 'Elevator permit', 'agency' => 'DOB', 'flag' => 'permits', 'date' => 'filing_date', 'detail' => ['filing_status']],
        Models\DobNowElevatorDeviceDetails::class => ['label' => 'Elevator device', 'agency' => 'DOB', 'flag' => 'permits', 'date' => null, 'detail' => []],
        Models\DobJobFilings::class => ['label' => 'DOB job filing', 'agency' => 'DOB', 'flag' => 'permits', 'date' => 'pre__filing_date', 'detail' => ['job_type', 'job_status_descrp']],
        Models\DobNowJobFilings::class => ['label' => 'DOB NOW job filing', 'agency' => 'DOB', 'flag' => 'permits', 'date' => null, 'detail' => ['job_type', 'filing_status']],
        Models\DepCatsPermits::class => ['label' => 'DEP boiler permit', 'agency' => 'DEP', 'flag' => 'permits', 'date' => 'issuedate', 'detail' => ['status']],
        Models\LandmarkPermits::class => ['label' => 'Landmarks permit', 'agency' => 'LPC', 'flag' => 'permits', 'date' => 'received_date', 'detail' => []],
        Models\LandmarkViolations::class => ['label' => 'Landmarks violation', 'agency' => 'LPC', 'flag' => null, 'date' => 'vio_date', 'detail' => []],
        Models\LandmarkComplaints::class => ['label' => 'Landmarks complaint', 'agency' => 'LPC', 'flag' => null, 'date' => 'date', 'detail' => []],
        Models\BSAApplicationStatus::class => ['label' => 'BSA application', 'agency' => 'BSA', 'flag' => 'permits', 'date' => 'date', 'detail' => ['status']],
        Models\ServiceRequests311::class => ['label' => '311 request', 'agency' => '311', 'flag' => null, 'date' => 'created_date', 'detail' => ['complaint_type', 'status']],
    ],
];
