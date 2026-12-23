<?php

namespace App\Http\Controllers;

use App\Models\HpdAnnualMailing;
use App\Models\HpdAnnualMailingFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class HpdAnnualMailingFilesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'mailing_id' => 'required',
            'file_type' => 'required',
            'description' => 'required',
            'file' => 'mimes:pdf'
        ]);

        $this->authorizeMailing(HpdAnnualMailing::find($request->input('mailing_id')));

        $data = $request->only('mailing_id',
            'file_type',
            'description',
            'file_upload_date');

        if ($request->file('file')) {
            $path = $request->file('file')->store('public/annualmailingfiles');
            $data['file_url'] = $path;
        }

        $mailing = HpdAnnualMailing::find($data['mailing_id']);
        $this->authorizeMailing($mailing);
        $mailing->files()->create($data);

        return redirect()->route('hpdmailing.show',$data['mailing_id']);

    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\HpdAnnualMailingFiles $hpdmailingfile
     * @return \Illuminate\Http\Response
     */
    public function show(HpdAnnualMailingFiles $hpdmailingfile)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\HpdAnnualMailingFiles $hpdmailingfile
     * @return \Illuminate\Http\Response
     */
    public function edit(HpdAnnualMailingFiles $hpdmailingfile)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\HpdAnnualMailingFiles $hpdmailingfile
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, HpdAnnualMailingFiles $hpdmailingfile)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\HpdAnnualMailingFiles $hpdmailingfile
     * @return \Illuminate\Http\Response
     */
    public function destroy(HpdAnnualMailingFiles $hpdmailingfile)
    {
        $this->authorizeMailing(HpdAnnualMailing::find($hpdmailingfile->mailing_id));
        $mailingid = $hpdmailingfile->mailing_id;
        Storage::delete($hpdmailingfile->file_url);
        $hpdmailingfile->delete();

        return redirect()->route('hpdmailing.show',$mailingid);
    }

    /**
     * SECURITY: HPD mailings hold tenant names, addresses and phone numbers.
     * Only the owner of the mailing's property, or PBS staff (level 5+), may
     * read or change one. The ownership check used to be commented out.
     */
    private function authorizeMailing($hpdmailing)
    {
        abort_if(!$hpdmailing, 404);
        $user = Auth::user();
        if ($user && method_exists($user, 'level') && $user->level() >= 5) {
            return;
        }
        $owns = $user && $user->properties()->withoutAll()->whereKey($hpdmailing->property_id)->exists();
        abort_unless($owns, 404);
    }
}
