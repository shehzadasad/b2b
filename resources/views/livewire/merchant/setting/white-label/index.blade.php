<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\WhiteLabelConfiguration;

new #[Layout('layouts.app')] class extends Component {
    use \Livewire\WithFileUploads;
    public $user;

    public $logo_file;
    public $logo_url;

    public $configuration = [];
    public $company;
    public $accent_color;

    public function rules()
    {
        return [
            'accent_color' => ['required'],
        ];
    }
    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadData();
    }

    public function reloadData()
    {
        $this->configuration = WhiteLabelConfiguration::where('company_id', $this->company->id)
            ->latest()
            ->first();
        if ($this->configuration) {
            $jsonConfig = json_decode($this->configuration->jsonData, true);
            $this->accent_color = $jsonConfig['accent_color'] ?? '#FF007A';
            $this->logo_url = $jsonConfig['logo_url'] ?? null;
        } else {
            $this->accent_color = '#3E4784';
            $this->logo_url = url('/assets/img/brand/qp.png');
        }
    }

    public function accentColorFn($color)
    {
        $this->accent_color = $color;
    }

    public function save()
    {
        $validated = $this->validate();

        try {
            $configuration = WhiteLabelConfiguration::where('company_id', $this->company->id)
                ->latest()
                ->first();
            if (!$configuration) {
                $configuration = new WhiteLabelConfiguration();
                $jsonConfig['logo_url'] = $this->logo_url;
                $jsonConfig['accent_color'] = $this->accent_color;
                $configuration->jsonData = json_encode($jsonConfig);
                $configuration->company_id = $this->company->id;
                $configuration->user_id = $this->user->id;
            } else {
                $jsonConfig = json_decode($configuration->jsonData, true);
                $jsonConfig['accent_color'] = $this->accent_color;
                if (!isset($jsonConfig['logo_url'])) {
                    $jsonConfig['logo_url'] = $this->logo_url;
                }
                $configuration->jsonData = json_encode($jsonConfig);
            }

            $configuration->save();

            $this->dispatch('alert_pop', 'success', 'Information updated successfully');
            $this->reloadData();
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }

    public function logo_save()
    {
        $this->validate([
            'logo_file' => 'image|max:1024', // 1MB Max
        ]);

        $uuid = \Illuminate\Support\Str::uuid();
        $filePath = 'logos/' . $uuid . '.png';

        $uploaded = true;
        try {
            $originalName = $this->logo_file->getClientOriginalName();
            $extension = $this->logo_file->getClientOriginalExtension();
            $newName = $uuid . '.' . $extension;

            $path = $this->logo_file->storeAs('logos', $newName, 'azure');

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
            $configurationRecord = WhiteLabelConfiguration::where('company_id', $this->company->id)
                ->latest()
                ->first();
            if (!$configurationRecord) {
                $configurationRecord = new WhiteLabelConfiguration();
                $jsonConfig['logo_url'] = $file_url;
                $jsonConfig['accent_color'] = $this->accent_color;
                $configurationRecord->jsonData = json_encode($jsonConfig);
                $configurationRecord->company_id = $this->company->id;
                $configurationRecord->user_id = $this->user->id;
            } else {
                /*
                 * DEELETE EXISTING LOGO
                 * */

                if ($configurationRecord->jsonData) {
                    $jsonConfig = json_decode($configurationRecord->jsonData, true);
                    if (isset($jsonConfig['logo_url'])) {
                        $existingLogo = $jsonConfig['logo_url'];
                        \Illuminate\Support\Facades\Storage::disk('azure')->delete($existingLogo);
                    }
                }

                $jsonConfig = json_decode($configurationRecord->jsonData, true);
                $jsonConfig['logo_url'] = $file_url;
                if (!isset($jsonConfig['accent_color'])) {
                    $jsonConfig['accent_color'] = $this->accent_color;
                }
                $configurationRecord->jsonData = json_encode($jsonConfig);
            }

            $configurationRecord->save();
            $this->logo_file = null;
            $this->reloadData();

            $this->dispatch('alert_pop', 'success', 'Logo uploaded successfully');
        } else {
            $this->dispatch('alert_pop', 'error', 'There was some error while uploading the image');
        }
    }
}; ?>
<div>
    @include('layouts.includes.loader')
    {!! generateBreadcrumb(
        [['name' => 'Settings', 'url' => '#'], ['name' => 'White Label', 'url' => 'setting.white-label']],
        2,
    ) !!}
    <div style="border-radius: 12px;"
        class="d-flex p-3 pt-0 bg-white justify-content-md-start justify-content-center flex-col col-12 align-items-center">
        {{-- <div class="w-100 main-heading text-md-start text-center">
            Settings
        </div> --}}
        <div class="w-100 main-heading text-md-start text-center">
            White-Label Configuraion
        </div>
        <div class="w-100 white-label-configuration-sub-text text-md-start text-center">
            You can set the logo and color
        </div>
        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Company Logo
            </div>
            <div class="cl-sub-heading w-100 text-start">
                You can set a company logo and custom color for invoices
            </div>
            <div class="w-100 mt-3">
                <form wire:submit.prevent="logo_save" enctype="multipart/form-data" action="#" method="POST">
                    <div class="row">
                        <div class="col-12 col-md-6">
                            {!! textInput('Choose Logo File', 'logo_file', false, 'null', 'file', 'logo_file', $logo_file) !!}
                        </div>
                        <div class="w-100 text-start mt-3">
                            <button type="submit" class="cl-save-button col-12 col-md-1">Upload</button>
                        </div>
                    </div>
                </form>
            </div>

        </div>

        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Choose your accent color for invoice
            </div>
            <div class="cl-sub-heading w-100 text-start">
                Tailor the of your interface to suit your uniqe style
            </div>
            <div class="w-100 mt-3">
                <form wire:submit.prevent="save" action="#" method="POST">
                    {{-- <div class="row">
                        <div class="col-md-12 mb-3">
                            {!! textInput('Choose Primary Color', 'primary_color', true, 'null', 'color', 'primary_color', $primary_color) !!}
                        </div>
                    </div> --}}

                    <div class="color-selector">
                        <div class="color-option rounded-circle {{ $accent_color == '#FF007A' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#FF007A')" data-color="#FF007A"
                            style="background-color: #FF007A;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                        <div class="color-option rounded-circle {{ $accent_color == '#F79009' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#F79009')" data-color="#F79009"
                            style="background-color: #F79009;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                        <div class="color-option rounded-circle {{ $accent_color == '#7F56D9' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#7F56D9')" data-color="#7F56D9"
                            style="background-color: #7F56D9;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                        <div class="color-option rounded-circle {{ $accent_color == '#17B26A' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#17B26A')" data-color="#17B26A"
                            style="background-color: #17B26A;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                        <div class="color-option rounded-circle {{ $accent_color == '#2E90FA' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#2E90FA')" data-color="#2E90FA"
                            style="background-color: #2E90FA;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                        <div class="color-option rounded-circle {{ $accent_color == '#3E4784' ? 'selected' : '' }}"
                            wire:click="accentColorFn('#3E4784')" data-color="#3E4784"
                            style="background-color: #3E4784;">
                            <span class="checkmark"><svg width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M20 6L9 17L4 12" stroke="white" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg></span>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-3 col-12 mb-3">
                            <div class="form-group">
                                <label for="customColorPicker" class="form-label">Or Choose Custom Color</label>
                                <input wire:model.live="accent_color" name="accent_color" value="#2E90FA"
                                    class="form-control" id="customColorPicker" type="color" placeholder="null"
                                    required>
                            </div>
                        </div>
                    </div>
                    <div class="w-100 text-start">
                        <button type="submit" class="cl-save-button col-12 col-md-1">Save</button>
                    </div>
                    <div id="selectedColor" class="d-none selected-color">Selected Color: None</div>
                </form>
            </div>

        </div>

        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Preview Invoice
            </div>
            <div class="cl-sub-heading w-100 text-start">
                Invoice template that you can use
            </div>
            <div class="w-100">
                <div class="col-md-9 col-12 mt-3 preview-invoice">
                    <div class="d-flex justify-content-center align-items-center w-100 flex-col">
                        <div style="background: {{ $accent_color }};"
                            class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col p-3 pi-top-div">
                            <div
                                class="col-md-6 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col">
                                <div class="p-3 pi-top-logo d-flex justify-content-center align-items-center flex-col">
                                    <div class="pi-logo">
                                        <img src="{{ $logo_url }}" style="height: 36px; max-height: 36px;" />
                                    </div>
                                    <div
                                        class="pi-poweredBy mt-2 d-flex justify-content-center align-items-center flex-row">
                                        <div>
                                            Powered By
                                        </div>
                                        <div class="ms-1">
                                            <img style="height: 10pt" src="{{ url('/assets/img/brand/qp.png') }}" />
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="p-3 ms-md-2 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                    <div class="pi-invoice-heading w-100 text-md-start text-center">Invoice</div>
                                    <div class="pi-invoice-sub-heading w-100 text-md-start text-center mt-2">
                                        www.capsule.com</div>
                                    <div class="pi-invoice-sub-heading w-100 text-md-start text-center mt-1">(684) 879
                                        - 0102</div>
                                </div>
                            </div>
                            <div
                                class="col-md-6 d-flex justify-content-md-end justify-content-center align-items-center">
                                <div class="pi-invoice-id-wrapper rounded-pill">
                                    <div style="color: {{ $accent_color }};" id="custom-color" class="pi-invoice-id">
                                        Nº: 000027
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="mt-4 w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                            <div class="d-flex justify-content-center align-items-center flex-col w-100">
                                <button
                                    style=" background: {{ $accent_color }}; border: 1px solid {{ $accent_color }}; filter: drop-shadow(0px 0px 4px {{ $accent_color }});"
                                    class="pi-button-custom pi-button1-text col-12 col-md-auto d-flex justify-content-center align-items-center flex-row">
                                    Apply for <span class="mx-1">
                                        <img src="{{ $logo_url }}" width="21" height="20"
                                            alt="">
                                    </span> Net Terms
                                </button>
                                <button class="pi-button2 mt-2 pi-button2-text col-12 col-md-auto">
                                    Pay By Card Or bank
                                </button>
                            </div>
                            <div class="d-flex mt-3 mt-md-0 justify-content-center align-items-center flex-col w-100">
                                <div class="w-100 text-start pi-bill-to">
                                    Bill To:
                                </div>
                                <div class="w-100 text-start mt-3 pi-bill-to-name">
                                    Mauro Sicard
                                </div>
                                <div class="w-100 text-start mt-1 pi-bill-to-sub-heading">
                                    Pablo Alto, San Francisco, CA 92102, United States of America
                                </div>
                                <div class="w-100 text-start mt-1 pi-bill-to-sub-heading">
                                    (612) 856 - 0989
                                </div>
                                <div class="w-100 text-start mt-1 pi-bill-to-sub-heading">
                                    contact@capsule.com
                                </div>
                            </div>
                            <div class="d-flex mt-3 mt-md-0 justify-content-center align-items-center flex-col w-100">
                                <div class="w-100 text-start pi-bill-to">
                                    Date:
                                </div>
                                <div class="w-100 text-start mt-3 pi-bill-to-date">
                                    Invoice Date: <span class="pi-bill-to-date-span">June 26, 2024</span>
                                </div>
                                <div class="w-100 text-start mt-1 pi-bill-to-date">
                                    Due Date: <span class="pi-bill-to-date-span">June 26, 2024</span>
                                </div>
                            </div>
                        </div>
                        <div class="w-100 p-3 mt-4 table-responsive rt-table-wrapper">
                            <table class="table border-0 table-borderless">
                                <thead>
                                    <tr class="border-bottom">
                                        <th>
                                            <span class="p-2 rt-table-heading-custom custom-th"
                                                style=" background: {{ $accent_color }};">
                                                Item
                                            </span>
                                        </th>
                                        <th>
                                            <span class="p-2 rt-table-heading-custom custom-th"
                                                style=" background: {{ $accent_color }};">
                                                Quantity
                                            </span>
                                        </th>
                                        <th>
                                            <span class="p-2  rt-table-heading-custom custom-th"
                                                style=" background: {{ $accent_color }};">
                                                Taxable
                                            </span>
                                        </th>
                                        <th>
                                            <span class="p-2 rt-table-heading-custom custom-th"
                                                style=" background: {{ $accent_color }};">
                                                Price
                                            </span>
                                        </th>
                                        <th>
                                            <span class="p-2 rt-table-heading-custom custom-th"
                                                style=" background: {{ $accent_color }};">
                                                Total
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-bottom">
                                        <td style="width: 400pt;" class="py-4 rt-table-td-bold">Xyz</td>
                                        <td class="py-4 rt-table-td-normal">2</td>
                                        <td class="py-4 rt-table-td-normal">Yes
                                        </td>
                                        <td class="py-4 rt-table-td-normal">{{ formatCurrency('2000') }}</td>
                                        <td class="py-4 rt-table-td-bold">{{ formatCurrency('4000') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div
                            class="w-100 mt-4 d-flex justify-content-center justify-content-md-between align-items-start flex-col flex-md-row">
                            <div
                                class="rt-description-wrapper w-100 d-flex justify-content-center align-items-center flex-col">
                                <div class="w-100 text-start rt-description-heading">
                                    Invoice Description:
                                </div>
                                <div class="w-100 text-start rt-description-text">
                                    Lorem ipsum dolor sit amet, consectetur adipisicing elit. Facere optio consequatur
                                    repellat exercitationem cum, ut, repellendus ab maxime asperiores quas provident
                                    esse eveniet doloremque ipsum quod expedita corporis voluptates! Aliquid.
                                </div>
                            </div>
                            <div style="background: {{ $accent_color }}; filter: drop-shadow(0px 0px 4px {{ $accent_color }});"
                                class="rt-bill-wrapper ms-md-4 mt-4 mt-md-0 w-100 d-flex justify-content-center align-items-center flex-col">
                                <div
                                    class="rt-bill-row-wrapper w-100 d-flex justify-content-between align-items-center flex-row">
                                    <div class="rt-bill-row-text w-100 text-start">
                                        Subtotal
                                    </div>
                                    <div class="rt-bill-row-text w-100 text-end">
                                        {{ formatCurrency('18320') }}
                                    </div>
                                </div>
                                <div
                                    class="mt-2 rt-bill-row-wrapper w-100 d-flex justify-content-between align-items-center flex-row">
                                    <div class="rt-bill-row-text w-100 text-start">
                                        Discount
                                    </div>
                                    <div class="rt-bill-row-text w-100 text-end">
                                        {{ formatCurrency('320') }}
                                    </div>
                                </div>
                                <div
                                    class="mt-2 rt-bill-row-wrapper w-100 d-flex justify-content-between align-items-center flex-row">
                                    <div class="rt-bill-row-text w-100 text-start">
                                        TAX
                                    </div>
                                    <div class="rt-bill-row-text w-100 text-end">
                                        {{ formatCurrency('916') }}
                                    </div>
                                </div>
                                <div
                                    class="mt-2 rt-bill-row-total-price-wrapper w-100 d-flex justify-content-between align-items-center flex-row">
                                    <div class="rt-bill-row-text w-100 text-start">
                                        Invoice Total
                                    </div>
                                    <div class="rt-bill-row-total-price w-100 text-end">
                                        {{ formatCurrency('19236') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="w-100 mt-4 d-flex justify-content-center justify-content-md-between align-items-start flex-col flex-md-row">
                            <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                                <div class="w-100 text-start text-md-start text-center rt-footer-heading">
                                    Capsule Inc.
                                </div>
                                <div class="w-100 text-md-start text-center rt-footer-sub-text">
                                    www.capsule.com
                                </div>
                                <div class="w-100 text-md-start text-center rt-footer-sub-text">
                                    founder@capsul.com / +1 (817) 123-xxxxx
                                </div>
                                <div class="w-100 text-md-start text-center rt-footer-sub-text">
                                    2451 W. Grapevine Circle
                                </div>
                                <div class="w-100 text-md-start text-center rt-footer-sub-text">
                                    Suite 565
                                </div>
                                <div class="w-100 text-md-start text-center rt-footer-sub-text">
                                    Grapevine, TX 76051
                                </div>
                            </div>
                            <div
                                class="mt-4 me-md-2 mt-md-0 w-100 d-flex justify-content-center align-items-center flex-col">
                                <div
                                    class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-row">
                                    <img src="{{ $logo_url }}" style="height: 40px" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@push('css')
    <style>
        .pi-button-custom {
            padding: 8px 12px;
            border-radius: 8px;
        }

        .rt-table-heading-custom {
            border-radius: 2px;
            color: #fff;
        }
    </style>
@endpush
