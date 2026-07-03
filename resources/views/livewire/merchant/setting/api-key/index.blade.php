<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\MerchantApiKey;

new #[Layout('layouts.app')] class extends Component {
    public $user;
    public $company;
    public $selectedModules = [];

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadData();
    }

    public function reloadData()
    {
        $new_key = \App\Models\ApiToken::where('company_id', $this->company->id)->first();
        if ($new_key) {
            if ($new_key->allowed_modules!=null) {
                $selectedModules = json_decode($new_key->allowed_modules);
                $ids = \App\Models\ApiTokenModule::whereIn('slug', $selectedModules)->count();
                if ($ids == 0) {
                    $this->selectedModules = [];
                } else {
                    $ids = \App\Models\ApiTokenModule::whereIn('slug', $selectedModules)->pluck('id')->toArray();
                    $this->selectedModules = $ids??[];
                }
            } else {
                $this->selectedModules =[];
            }

        }

    }

    public function generateKey()
    {
        try {
            $new_key = \App\Models\ApiToken::where('company_id', $this->company->id)->first();
            if (!$new_key) {
                $new_key = new \App\Models\ApiToken();
                $new_key->company_id = $this->company->id;
            }
            $new_key->token = \Illuminate\Support\Str::uuid() . '-' . $this->company->id;
            $new_key->name = "API Key";
            $new_key->save();

            $this->dispatch('alert_pop', 'success', 'Information updated successfully');
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function changeStatus()
    {
        $api_data = \App\Models\ApiToken::where('company_id', $this->company->id)->first();
        $api_data->status = !$api_data->status;
        $api_data->save();
        $this->dispatch('alert_pop', 'success', 'Status updated successfully');
    }

    public function saveModules($ids)
    {
        $this->selectedModules = json_decode($ids);
        if (empty($this->selectedModules)) {
            $this->dispatch('alert_pop', 'error', 'Please select at least one module');
            return;
        }

        $uniqueArray = array_unique($this->selectedModules);
        if (count($uniqueArray) == 0) {
            $this->dispatch('alert_pop', 'error', 'Please select at least one module');
            return;
        }
        $api_data = \App\Models\ApiTokenModule::whereIn('id', $uniqueArray)->pluck('slug')->toArray();
        $new_key = \App\Models\ApiToken::where('company_id', $this->company->id)->first();
        $new_key->allowed_modules = json_encode($api_data);
        $new_key->save();
        $this->dispatch('alert_pop', 'success', 'Modules updated successfully');

    }

    public function with(): array
    {
        $api_data = \App\Models\ApiToken::where('company_id', $this->company->id)->first();
        $modules = \App\Models\ApiTokenModule::whereNull('parent_id')->with('childModules')
            ->get();
        return [
            'api_keys' => $api_data,
            'modules' => $modules
        ];
    }
}; ?>

<div>
    {!! generateBreadcrumb(
    [['name' => 'Settings', 'url' => '#'], ['name' => 'Referral Link', 'url' => 'setting.api.key']],
    2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
            </div>
        </div>
        <div class="card-body border-0">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card border-0 shadow">
                        <div class="card-header border-0">
                            <div
                                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                                <div class="w-100 text-md-start text-center">
                                    <h2 style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828">
                                        API Key
                                    </h2>
                                </div>
                                @if(!$api_keys)
                                    <div
                                        class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                                        <button wire:click="generateKey"
                                                class="btn btn-primary d-flex justify-content-center align-items-center flex-row"
                                                type="button">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                 xmlns="http://www.w3.org/2000/svg">
                                                <path d="M9.99984 4.16797V15.8346M4.1665 10.0013H15.8332" stroke="white"
                                                      stroke-width="1.66667" stroke-linecap="round"
                                                      stroke-linejoin="round"/>
                                            </svg>
                                            <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                            Generate API Key
                                         </span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="text-lg fw-bold text-dark flex gap-2">
                                            {{ $api_keys->token ?? 'N/A' }}
                                            @if($api_keys)
                                                <span class="d-flex flex-row gap-3">
                                                     @if($api_keys->status)
                                                        <span wire:ignore.self data-bs-toggle="tooltip"
                                                              data-bs-placement="top" title="Status">
                                                            <span wire:click="changeStatus">
                                                            <svg width="50" height="25" style="cursor: pointer;"
                                                                 viewBox="0 0 50 25" xmlns="http://www.w3.org/2000/svg">
                                                                <rect x="0" y="0" width="50" height="25" rx="12.5"
                                                                      fill="#FF007A" id="switch-bg"/>
                                                                <circle cx="37.5" cy="12.5" r="10" fill="white"
                                                                        id="toggle-circle"/>
                                                                </svg>
                                                            </span>
                                                        </span>
                                                    @else
                                                        <span wire:ignore.self data-bs-toggle="tooltip"
                                                              data-bs-placement="top" title="Status">
                                                            <span wire:click="changeStatus">
                                                                <svg width="50" height="25" style="cursor: pointer;"
                                                                     viewBox="0 0 50 25"
                                                                     xmlns="http://www.w3.org/2000/svg">
                                                                    <rect x="0" y="0" width="50" height="25" rx="12.5"
                                                                          fill="#aaa" id="switch-bg"/>
                                                                    <circle cx="12.5" cy="12.5" r="10" fill="white"
                                                                            id="toggle-circle"/>
                                                                </svg>
                                                            </span>
                                                        </span>
                                                    @endif
                                                     <span wire:ignore.self data-bs-toggle="tooltip"
                                                           data-bs-placement="top" title="Copy Token">
                                                            <svg class="copyToClipboardSVG" style="cursor: pointer"
                                                                 onclick="copy(`{{ $api_keys->token }}`)" width="20"
                                                                 height="20"
                                                                 viewBox="0 0 20 20" fill="none"
                                                                 xmlns="http://www.w3.org/2000/svg">
                                                                <g clip-path="url(#clip0_3096_64871)">
                                                                    <path
                                                                        d="M4.1665 12.5013C3.38993 12.5013 3.00165 12.5013 2.69536 12.3744C2.28698 12.2053 1.96253 11.8808 1.79337 11.4724C1.6665 11.1662 1.6665 10.7779 1.6665 10.0013V4.33464C1.6665 3.40121 1.6665 2.9345 1.84816 2.57798C2.00795 2.26438 2.26292 2.00941 2.57652 1.84962C2.93304 1.66797 3.39975 1.66797 4.33317 1.66797H9.99984C10.7764 1.66797 11.1647 1.66797 11.471 1.79484C11.8794 1.96399 12.2038 2.28845 12.373 2.69683C12.4998 3.00311 12.4998 3.3914 12.4998 4.16797M10.1665 18.3346H15.6665C16.5999 18.3346 17.0666 18.3346 17.4232 18.153C17.7368 17.9932 17.9917 17.7382 18.1515 17.4246C18.3332 17.0681 18.3332 16.6014 18.3332 15.668V10.168C18.3332 9.23455 18.3332 8.76784 18.1515 8.41132C17.9917 8.09771 17.7368 7.84275 17.4232 7.68296C17.0666 7.5013 16.5999 7.5013 15.6665 7.5013H10.1665C9.23308 7.5013 8.76637 7.5013 8.40985 7.68296C8.09625 7.84275 7.84128 8.09771 7.68149 8.41132C7.49984 8.76784 7.49984 9.23455 7.49984 10.168V15.668C7.49984 16.6014 7.49984 17.0681 7.68149 17.4246C7.84128 17.7382 8.09625 17.9932 8.40985 18.153C8.76637 18.3346 9.23308 18.3346 10.1665 18.3346Z"
                                                                        stroke="#FF007A" stroke-width="1.66667"
                                                                        stroke-linecap="round"
                                                                        stroke-linejoin="round"/>
                                                                </g>
                                                                <defs>
                                                                    <clipPath id="clip0_3096_64871">
                                                                        <rect width="20" height="20" fill="white"/>
                                                                    </clipPath>
                                                                </defs>
                                                            </svg>
                                                     </span>
                                                     <span wire:ignore.self data-bs-toggle="tooltip"
                                                           data-bs-placement="top" title="Revoke Token">
                                                          <svg wire:click="generateKey" style="cursor: pointer"
                                                               width="20" height="20"
                                                               viewBox="0 0 24 24" fill="none"
                                                               xmlns="http://www.w3.org/2000/svg">
                                                                <path
                                                                    d="M17.6569 6.34315C16.1716 4.85786 14.1716 4 12 4C7.58172 4 4 7.58172 4 12H1L4.5 15.5L8 12H5C5 8.68629 7.68629 6 11 6C12.5913 6 14.1174 6.63214 15.2426 7.75736L17.6569 6.34315ZM20 12C20 15.3137 17.3137 18 14 18C12.4087 18 10.8826 17.3679 9.75736 16.2426L7.34315 17.6569C8.82843 19.1421 10.8284 20 13 20C17.4183 20 21 16.4183 21 12H24L20.5 8.5L17 12H20Z"
                                                                    fill="#FF007A" stroke="#FF007A"
                                                                    stroke-width="1.5" stroke-linecap="round"
                                                                    stroke-linejoin="round"/>
                                                            </svg>
                                                     </span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card border-0 shadow">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="text-lg fw-bold text-dark flex gap-2">
                                            <span>API Modules</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12" wire:ignore x-data="moduleSelection({{ $modules->toJson()}})">
                                    <div>
                                        <style>
                                            .form-check-input:checked {
                                                background-color: #FF007A !important;
                                                border-color: #FF007A !important;
                                            }

                                            .form-check-input:focus {
                                                border-color: #FF007A;
                                                box-shadow: 0 0 0 0.25rem rgba(255, 0, 122, 0.25);
                                            }
                                        </style>

                                        <ul class="list-group" style="overflow-y: auto; max-height: 300px;">
                                            @foreach($modules as $row)
                                                <!-- Parent Item -->
                                                <li class="list-group-item" key="{{$row->id}}">
                                                    <input class="form-check-input me-1" type="checkbox"
                                                           x-model="selectedModules"
                                                           :value="{{ $row->id }}"
                                                           x-bind:checked="isSelected({{ $row->id }})"
                                                           @click="toggleParent({{ intval($row->id) }})">
                                                    <label class="form-check-label"
                                                           :class="{ 'fw-bold': isSelected({{ $row->id }}) }">
                                                        {{ $row->title }}
                                                    </label>

                                                    <!-- Child Items -->
                                                    <ul class="list-group ms-4" key="child_{{$row->id}}">
                                                        @foreach($row->childModules as $child)
                                                            <li class="list-group-item pt-0 pb-0" key="{{$child->id}}">
                                                                <input class="form-check-input me-1" type="checkbox"
                                                                       x-model="selectedModules"
                                                                       :value="{{ $child->id }}"
                                                                       x-bind:checked="isSelected({{ $child->id }})"
                                                                       @click="toggleChild({{ $child->parent_id }}, {{ $child->id }})">
                                                                <label class="form-check-label"
                                                                       :class="{ 'fw-bold': isSelected({{ $child->id }}) }">
                                                                    {{ $child->title }}
                                                                </label>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <button class="btn btn-primary mt-3 float-end" id="saveBtn" data-ids="[]">
                                        Save
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    function moduleSelection(modules) {
        return {
            selectedModules: {{json_encode($selectedModules)}},
            toggleParent(parentId) {
                parentId = parseInt(parentId);
                const parent = modules.find(module => module.id === parentId);
                const childIds = parent?.child_modules?.map(child => child.id) || [];

                if (this.selectedModules.includes(parentId)) {
                    // Deselect parent and all child checkboxes
                    this.selectedModules = this.selectedModules.filter(id => !childIds.includes(id));
                    this.selectedModules = this.selectedModules.filter(id => id != parentId);
                } else {
                    // Select parent and all child checkboxes
                    this.selectedModules = [...new Set([...this.selectedModules, ...childIds])];
                    this.selectedModules.push(parentId);
                }

                document.getElementById('saveBtn').setAttribute('data-ids', JSON.stringify(this.selectedModules));
            },

            toggleChild(parentId, childId) {
                parentId = parseInt(parentId);
                childId = parseInt(childId);
                const parent = modules.find(module => module.id === parentId);
                const childIds = parent?.child_modules?.map(child => child.id) || [];

                if (this.selectedModules.includes(childId)) {
                    // If a child is selected, ensure the parent is selected
                    this.selectedModules = this.selectedModules.filter(id => id != childId);

                    // Check if any other child is selected; if none are selected, remove the parent
                    const anyChildSelected = childIds.some(id => this.selectedModules.includes(id));
                    if (!anyChildSelected) {
                        // If no child is selected, remove the parent
                        this.selectedModules = this.selectedModules.filter(id => id != parentId);
                    }
                } else {
                    // Add child to selectedModules
                    this.selectedModules.push(childId);
                    if (!this.selectedModules.includes(parentId)) {
                        this.selectedModules.push(parentId);
                    }
                }
                document.getElementById('saveBtn').setAttribute('data-ids', JSON.stringify(this.selectedModules));
            },

            isSelected(id) {
                return this.selectedModules.includes(id);
            }
        };
    }
</script>

@push('js')
    <script>
        document.addEventListener('livewire:init', () => {
            document.getElementById('saveBtn').setAttribute('data-ids', JSON.stringify({{json_encode($selectedModules)}}));

            document.getElementById('saveBtn').addEventListener('click', function () {
                @this.saveModules(document.getElementById('saveBtn').getAttribute('data-ids'));
            });
        });
        const copy = (apiKey) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(apiKey)
                    .then(() => {
                        alert('Copied successfully!');
                    })
                    .catch(err => {
                        alert('Error: ' + err);
                    });
            } else {
                // Fallback for browsers that do not support the Clipboard API
                const textArea = document.createElement('textarea');
                textArea.value = apiKey;
                // Avoid scrolling to bottom
                textArea.style.position = 'fixed';
                textArea.style.top = '0';
                textArea.style.left = '0';
                textArea.style.width = '2em';
                textArea.style.height = '2em';
                textArea.style.padding = '0';
                textArea.style.border = 'none';
                textArea.style.outline = 'none';
                textArea.style.boxShadow = 'none';
                textArea.style.background = 'transparent';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    const successful = document.execCommand('copy');
                    const msg = successful ? 'Copied successfully!' : 'Copy failed';
                    alert(msg);
                } catch (err) {
                    alert('Error: ' + err);
                }

                document.body.removeChild(textArea);
            }
        };
    </script>
@endpush
