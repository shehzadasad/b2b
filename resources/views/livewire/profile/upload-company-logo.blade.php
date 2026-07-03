<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {
    use \Livewire\WithFileUploads;

    public $user;
    public $company;
    public $logo_file;
    public $logo_url;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
    }

    public function logo_save()
    {

        //$extension = $this->logo_file->getClientOriginalExtension();
        //$originalName = $this->logo_file->getClientOriginalName();
        //dd('name',$originalName);

        $this->validate([
            'logo_file' => 'mimes:jpeg,png,jpg,gif,JPEG|max:1024', 
        ]);

        $uuid = \Illuminate\Support\Str::uuid();
        $filePath = 'company_logos/' . $uuid . '.png';

        $uploaded = true;

        try {
            $originalName = $this->logo_file->getClientOriginalName();
            $extension = $this->logo_file->getClientOriginalExtension();
            $newName = $uuid . '.' . $extension;

            $path = $this->logo_file->storeAs('company_logos', $newName, 'azure');

            $file_url = \Illuminate\Support\Facades\Storage::disk('azure')->url($path);
            if (file_get_contents($file_url)) {
            } else {
                $uploaded = false;
            }
        } catch (\Exception $e) {
            $uploaded = false;
            $this->dispatch('alert_pop', 'error', 'There was some error while uploading the image');
            return;
        }

        if ($uploaded) {
            if($this->company->company_logo!=null){
                /* delete existing logo */
                $existingLogo = $this->company->company_logo;
                \Illuminate\Support\Facades\Storage::disk('azure')->delete($existingLogo);
            }
            /* saving company logo */
            $this->company->company_logo =  $file_url;
            $this->company->save();
            $this->logo_file = null;
            $this->dispatch('alert_pop', 'success', 'Logo uploaded successfully');
        }



    }



}; ?>
<div>
    @include('layouts.includes.loader')
    <form wire:submit.prevent="logo_save" class="w-100" enctype="multipart/form-data" action="#" method="POST">
        <div class="form-group mb-3">
        
            {!! textInput('Upload Logo File', 'logo_file', false, 'null', 'file', 'logo_file', $logo_file) !!}
            
        </div>
        <div class="col-12 mt-4 text-end">
            <button type="submit" class="col-md-auto col-12 invoice-accept-button">
                Upload Logo
            </button>
        </div>
    </form>
</div>